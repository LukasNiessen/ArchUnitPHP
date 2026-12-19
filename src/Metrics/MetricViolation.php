<?php

declare(strict_types=1);

namespace ArchUnitPHP\Metrics;

use ArchUnitPHP\Common\Assertion\RuleMetadata;
use ArchUnitPHP\Common\Assertion\Violation;
use ArchUnitPHP\Common\FluentApi\RuleMood;
use ArchUnitPHP\Common\Source\SourceLocation;

final readonly class MetricViolation extends Violation
{
    public MetricDefinition $metric;
    public MetricScope $scope;
    public string $subjectName;
    public MetricValue $actual;
    /** @var list<string> */
    public array $files;

    public function __construct(
        RuleMetadata $rule,
        MetricResult $result,
        public MetricComparison $comparison,
        public int|float|string $expected,
        public RuleMood $mood,
    ) {
        $this->metric = $result->metric;
        $this->scope = $result->subject->scope;
        $this->subjectName = $result->subject->name;
        $this->actual = $result->measurement;
        $this->files = $result->subject->files;
        parent::__construct($rule, count($this->files) === 1 ? new SourceLocation($this->files[0]) : null);
    }

    public function kind(): string
    {
        return $this->actual->isAvailable() ? 'metric-threshold' : 'metric-unavailable';
    }

    protected function facts(): array
    {
        return [
            'metric' => $this->metric->id,
            'scope' => $this->scope->value,
            'subject' => $this->subjectName,
            'files' => $this->files,
            'actual' => $this->actual->value,
            'unavailableReason' => $this->actual->reason,
            'comparison' => $this->comparison->value,
            'expected' => $this->expected,
            'mood' => $this->mood->value,
        ];
    }
}
