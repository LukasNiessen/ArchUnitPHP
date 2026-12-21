<?php

declare(strict_types=1);

namespace ArchUnitPHP\Namespaces;

use ArchUnitPHP\Common\Assertion\ProjectedPolicies;
use ArchUnitPHP\Common\Assertion\RuleMetadata;
use ArchUnitPHP\Common\Error\UserError;
use ArchUnitPHP\Common\Extraction\ProjectAnalysis;
use ArchUnitPHP\Common\FluentApi\Checkable;
use ArchUnitPHP\Common\FluentApi\CheckOptions;
use ArchUnitPHP\Common\FluentApi\RuleMood;
use ArchUnitPHP\Common\Matching\MatchTarget;
use ArchUnitPHP\Common\Matching\Pattern;
use ArchUnitPHP\Common\Matching\PatternSet;
use ArchUnitPHP\Common\Projection\SymbolProjector;

final readonly class NamespaceDependencyRule implements Checkable
{
    use NamespaceSelectors;

    /** @internal */
    public function __construct(
        private NamespaceSelection $subjects,
        private RuleMood $mood,
        private ?PatternSet $objects = null,
        private ?string $rationale = null,
    ) {
    }

    public function except(Pattern|string ...$patterns): self
    {
        return new self(
            $this->subjects,
            $this->mood,
            ($this->objects ?? PatternSet::all())->except(MatchTarget::NamespaceName, ...$patterns),
            $this->rationale,
        );
    }

    public function because(string $rationale): self
    {
        RuleMetadata::validateRationale($rationale);

        return new self($this->subjects, $this->mood, $this->objects, $rationale);
    }

    public function check(?CheckOptions $options = null): array
    {
        $objects = $this->objects ?? throw new UserError('A namespace dependency rule requires an object selector.');
        $rule = new RuleMetadata('namespaces.depend-on-namespaces', $this->rationale);
        $mood = $this->mood;
        $terminal = new NamespaceRule(
            $this->subjects,
            $rule,
            static function (
                RuleMetadata $rule,
                array $subjects,
                array $namespaces,
                ProjectAnalysis $analysis,
            ) use (
                $objects,
                $mood,
            ): array {
                $targets = [];
                foreach ($namespaces as $namespace) {
                    if ($namespace->matches($objects)) {
                        $targets[] = $namespace->name;
                    }
                }

                return ProjectedPolicies::dependencies(
                    SymbolProjector::namespaces($analysis),
                    $subjects,
                    $targets,
                    $rule,
                    $mood,
                );
            },
        );

        return $terminal->check($options);
    }

    protected function refine(MatchTarget $target, Pattern|string ...$patterns): static
    {
        return new self(
            $this->subjects,
            $this->mood,
            ($this->objects ?? PatternSet::all())->with($target, ...$patterns),
            $this->rationale,
        );
    }
}
