<?php

declare(strict_types=1);

namespace ArchUnitPHP\Types;

use ArchUnitPHP\Common\Assertion\RuleMetadata;
use ArchUnitPHP\Common\Assertion\Violation;
use ArchUnitPHP\Common\Extraction\ProjectAnalysis;
use ArchUnitPHP\Common\FluentApi\Checkable;
use ArchUnitPHP\Common\FluentApi\CheckOptions;
use ArchUnitPHP\Common\FluentApi\SelectionCheck;
use ArchUnitPHP\Common\Logging\CheckLog;
use ArchUnitPHP\Common\Logging\LogEvent;
use Closure;

final readonly class TypeRule implements Checkable
{
    /**
     * @internal
     * @param Closure(RuleMetadata,list<TypeInfo>,list<TypeInfo>,ProjectAnalysis,CheckOptions): list<Violation> $gather
     */
    public function __construct(
        private TypeSelection $subjects,
        private RuleMetadata $rule,
        private Closure $gather,
    ) {
    }

    public function because(string $rationale): self
    {
        return new self($this->subjects, $this->rule->because($rationale), $this->gather);
    }

    public function check(?CheckOptions $options = null): array
    {
        return CheckLog::run($options, $this->rule->id, $this->evaluate(...));
    }

    /** @return list<Violation> */
    private function evaluate(CheckOptions $options): array
    {
        $analysis = $this->subjects->project->analyze($options);
        CheckLog::write($options, LogEvent::ProjectionStarted, ['scope' => 'types']);
        $types = TypeInfo::collect($analysis);
        CheckLog::write($options, LogEvent::ProjectionCompleted, ['scope' => 'types', 'nodes' => count($types)]);
        $subjects = $this->subjects->selectedTypes($types);

        return SelectionCheck::evaluate(
            $subjects,
            $this->rule,
            $options,
            fn (array $selected): array => ($this->gather)($this->rule, $selected, $types, $analysis, $options),
        );
    }
}
