<?php

declare(strict_types=1);

namespace ArchUnitPHP\Slices;

use ArchUnitPHP\Common\Assertion\RuleMetadata;
use ArchUnitPHP\Common\Assertion\Violation;
use ArchUnitPHP\Common\Extraction\DependencyCompleteness;
use ArchUnitPHP\Common\FluentApi\Checkable;
use ArchUnitPHP\Common\FluentApi\CheckOptions;
use ArchUnitPHP\Common\FluentApi\SelectionCheck;
use Closure;

final readonly class SliceRule implements Checkable
{
    /**
     * @param Closure(list<string>, SliceSnapshot, CheckOptions): list<Violation> $gather
     * @internal
     */
    public function __construct(
        private SliceSelection $subjects,
        private RuleMetadata $rule,
        private Closure $gather,
        private bool $violationIsConclusive = true,
    ) {
    }

    public function check(?CheckOptions $options = null): array
    {
        $options ??= new CheckOptions();
        $analysis = $this->subjects->project->analyze($options);
        $snapshot = SliceProjector::project($analysis, $this->subjects->mapping);
        $subjects = $this->subjects->selectedSlices($snapshot->slices);

        return SelectionCheck::evaluate(
            $subjects,
            $this->rule,
            $options,
            function (array $selected) use ($snapshot, $analysis, $options): array {
                $names = array_map(static fn (SliceInfo $slice): string => $slice->name, $selected);
                $paths = array_merge(...array_map(static fn (SliceInfo $slice): array => $slice->files, $selected));
                $violations = ($this->gather)($names, $snapshot, $options);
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
