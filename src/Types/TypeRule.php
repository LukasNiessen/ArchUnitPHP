<?php

declare(strict_types=1);

namespace ArchUnitPHP\Types;

use ArchUnitPHP\Common\Assertion\RuleMetadata;
use ArchUnitPHP\Common\Assertion\Violation;
use ArchUnitPHP\Common\Extraction\ProjectAnalysis;
use ArchUnitPHP\Common\FluentApi\Checkable;
use ArchUnitPHP\Common\FluentApi\CheckOptions;
use ArchUnitPHP\Common\FluentApi\SelectionCheck;
use Closure;

final readonly class TypeRule implements Checkable
{
    /**
     * @internal
     * @param Closure(list<TypeInfo>, list<TypeInfo>, ProjectAnalysis, CheckOptions): list<Violation> $gather
     */
    public function __construct(
        private TypeSelection $subjects,
        private RuleMetadata $rule,
        private Closure $gather,
    ) {
    }

    public function check(?CheckOptions $options = null): array
    {
        $options ??= new CheckOptions();
        $analysis = $this->subjects->project->analyze($options);
        $types = TypeInfo::collect($analysis);
        $subjects = $this->subjects->selectedTypes($types);

        return SelectionCheck::evaluate(
            $subjects,
            $this->rule,
            $options,
            fn (array $selected): array => ($this->gather)($selected, $types, $analysis, $options),
        );
    }
}
