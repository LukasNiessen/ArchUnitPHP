<?php

declare(strict_types=1);

namespace ArchUnitPHP\Namespaces;

use ArchUnitPHP\Common\Assertion\RuleMetadata;
use ArchUnitPHP\Common\Assertion\Violation;
use ArchUnitPHP\Common\Extraction\DependencyCompleteness;
use ArchUnitPHP\Common\Extraction\ProjectAnalysis;
use ArchUnitPHP\Common\FluentApi\Checkable;
use ArchUnitPHP\Common\FluentApi\CheckOptions;
use ArchUnitPHP\Common\FluentApi\SelectionCheck;
use ArchUnitPHP\Common\Logging\CheckLog;
use ArchUnitPHP\Common\Logging\LogEvent;
use Closure;

final readonly class NamespaceRule implements Checkable
{
    /**
     * @internal
     * @param Closure(RuleMetadata, list<string>, list<NamespaceInfo>, ProjectAnalysis): list<Violation> $gather
     */
    public function __construct(
        private NamespaceSelection $subjects,
        private RuleMetadata $rule,
        private Closure $gather,
        private bool $violationIsConclusive = true,
    ) {
    }

    public function because(string $rationale): self
    {
        return new self($this->subjects, $this->rule->because($rationale), $this->gather, $this->violationIsConclusive);
    }

    public function check(?CheckOptions $options = null): array
    {
        return CheckLog::run($options, $this->rule->id, $this->evaluate(...));
    }

    /** @return list<Violation> */
    private function evaluate(CheckOptions $options): array
    {
        $analysis = $this->subjects->project->analyze($options);
        CheckLog::write($options, LogEvent::ProjectionStarted, ['scope' => 'namespaces']);
        $all = NamespaceInfo::collect($analysis);
        CheckLog::write($options, LogEvent::ProjectionCompleted, ['scope' => 'namespaces', 'nodes' => count($all)]);
        $subjects = $this->subjects->selectedNamespaces($all);

        return SelectionCheck::evaluate(
            $subjects,
            $this->rule,
            $options,
            function (array $selected) use ($all, $analysis, $options): array {
                $names = array_map(static fn (NamespaceInfo $info): string => $info->name, $selected);
                $files = array_merge(...array_map(static fn (NamespaceInfo $info): array => $info->files, $selected));
                $violations = ($this->gather)($this->rule, $names, $all, $analysis);
                DependencyCompleteness::requireKnown(
                    $analysis,
                    $files,
                    $options->strictness,
                    $this->violationIsConclusive && $violations !== [],
                );

                return $violations;
            },
        );
    }
}
