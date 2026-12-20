<?php

declare(strict_types=1);

namespace ArchUnitPHP\Layers;

use ArchUnitPHP\Common\Assertion\ProjectedPolicies;
use ArchUnitPHP\Common\Assertion\RuleMetadata;
use ArchUnitPHP\Common\Assertion\Violation;
use ArchUnitPHP\Common\Error\UserError;
use ArchUnitPHP\Common\Extraction\DependencyCompleteness;
use ArchUnitPHP\Common\Extraction\ProjectContext;
use ArchUnitPHP\Common\FluentApi\Checkable;
use ArchUnitPHP\Common\FluentApi\CheckOptions;
use ArchUnitPHP\Common\FluentApi\RuleMood;
use ArchUnitPHP\Common\Logging\CheckLog;
use ArchUnitPHP\Common\Logging\LogEvent;

final readonly class LayerArchitecture implements Checkable
{
    /**
     * @param list<LayerDefinition> $definitions
     * @param list<LayerPolicy> $policies
     */
    private function __construct(
        private ProjectContext $project,
        private array $definitions,
        private array $policies,
        private ?string $rationale = null,
    ) {
    }

    /** @internal */
    public static function forProject(ProjectContext $project): self
    {
        return new self($project, [], []);
    }

    public function layer(string $name, LayerSelector $selector): self
    {
        $definition = new LayerDefinition($name, $selector);
        if (in_array($name, $this->names(), true)) {
            throw new UserError('Duplicate layer "' . $name . '".');
        }

        return new self($this->project, [...$this->definitions, $definition], $this->policies, $this->rationale);
    }

    public function whereLayer(string $name): LayerPolicyStage
    {
        $this->requireDefined($name);

        return new LayerPolicyStage($this, $name);
    }

    /** @internal */
    public function withPolicy(LayerPolicy $policy): self
    {
        $this->requireDefined($policy->subject);
        foreach ($policy->targets as $target) {
            $this->requireDefined($target);
        }

        return new self($this->project, $this->definitions, [...$this->policies, $policy], $this->rationale);
    }

    public function because(string $rationale): self
    {
        RuleMetadata::validateRationale($rationale);

        return new self($this->project, $this->definitions, $this->policies, $rationale);
    }

    public function check(?CheckOptions $options = null): array
    {
        return CheckLog::run($options, 'layers.check', $this->evaluate(...));
    }

    /** @return list<Violation> */
    private function evaluate(CheckOptions $options): array
    {
        if ($this->policies === []) {
            throw new UserError('A layered architecture needs at least one dependency policy.');
        }
        $analysis = $this->project->analyze($options);
        CheckLog::write($options, LogEvent::ProjectionStarted, ['scope' => 'layers']);
        $membership = new LayerMembership($analysis, $this->definitions);
        $graph = LayerProjector::project($analysis, $membership);
        CheckLog::write($options, LogEvent::ProjectionCompleted, [
            'scope' => 'layers', 'nodes' => count($graph->nodes), 'edges' => count($graph->edges),
        ]);
        CheckLog::write($options, LogEvent::Selection, ['subjects' => count($this->definitions)]);

        $violations = [];
        foreach ($this->definitions as $definition) {
            if ($membership->files($definition->name) === [] && !$options->allowEmptyTests) {
                $violations[] = new EmptyLayerViolation($definition->name, $this->rationale);
            }
        }

        foreach ($this->policies as $policy) {
            $rule = new RuleMetadata(
                $policy->mood === RuleMood::Should
                    ? 'layers.may-only-depend-on-layers' : 'layers.may-not-depend-on-layers',
                $this->rationale,
            );
            $found = ProjectedPolicies::dependencies(
                $graph,
                [$policy->subject],
                $policy->targets,
                $rule,
                $policy->mood,
            );
            DependencyCompleteness::requireKnown(
                $analysis,
                $membership->files($policy->subject),
                $options->strictness,
                $found !== [],
            );
            array_push($violations, ...$found);
        }
        usort($violations, static fn (Violation $left, Violation $right): int => $left->compare($right));

        return $violations;
    }

    /** @return list<string> */
    private function names(): array
    {
        return array_map(static fn (LayerDefinition $definition): string => $definition->name, $this->definitions);
    }

    private function requireDefined(string $name): void
    {
        if (!in_array($name, $this->names(), true)) {
            throw new UserError('Undefined layer "' . $name . '".');
        }
    }
}
