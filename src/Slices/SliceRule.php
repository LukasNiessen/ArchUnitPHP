<?php

declare(strict_types=1);

namespace ArchUnitPHP\Slices;

use ArchUnitPHP\Common\Assertion\RuleMetadata;
use ArchUnitPHP\Common\Assertion\Violation;
use ArchUnitPHP\Common\Extraction\DependencyCompleteness;
use ArchUnitPHP\Common\FluentApi\Checkable;
use ArchUnitPHP\Common\FluentApi\CheckOptions;
use ArchUnitPHP\Common\FluentApi\SelectionCheck;
use ArchUnitPHP\Common\Logging\CheckLog;
use ArchUnitPHP\Common\Logging\LogEvent;
use Closure;

final readonly class SliceRule implements Checkable
{
    /**
     * @param Closure(RuleMetadata, list<string>, SliceSnapshot, CheckOptions): list<Violation> $gather
     * @internal
     */
    public function __construct(
        private SliceSelection $subjects,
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
        CheckLog::write($options, LogEvent::ProjectionStarted, ['scope' => 'slices']);
        $snapshot = SliceProjector::project($analysis, $this->subjects->mapping);
        CheckLog::write($options, LogEvent::ProjectionCompleted, [
            'scope' => 'slices', 'nodes' => count($snapshot->slices), 'edges' => count($snapshot->graph->edges),
        ]);
        $subjects = $this->subjects->selectedSlices($snapshot->slices);

        return SelectionCheck::evaluate(
            $subjects,
            $this->rule,
            $options,
            function (array $selected) use ($snapshot, $analysis, $options): array {
                $names = array_map(static fn (SliceInfo $slice): string => $slice->name, $selected);
                $paths = array_merge(...array_map(static fn (SliceInfo $slice): array => $slice->files, $selected));
                $violations = ($this->gather)($this->rule, $names, $snapshot, $options);
                DependencyCompleteness::requireKnown(
                    $analysis,
                    $paths,
                    $options->strictness,
                    $this->violationIsConclusive && $violations !== [],
                );

                return $violations;
            },
        );
    }
}
