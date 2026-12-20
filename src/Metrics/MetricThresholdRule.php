<?php

declare(strict_types=1);

namespace ArchUnitPHP\Metrics;

use ArchUnitPHP\Common\Assertion\RuleMetadata;
use ArchUnitPHP\Common\Assertion\Violation;
use ArchUnitPHP\Common\FluentApi\Checkable;
use ArchUnitPHP\Common\FluentApi\CheckOptions;
use ArchUnitPHP\Common\FluentApi\RuleMood;
use ArchUnitPHP\Common\FluentApi\SelectionCheck;
use ArchUnitPHP\Common\Logging\CheckLog;
use Closure;

final readonly class MetricThresholdRule implements Checkable
{
    /**
     * @param Closure(int|float): mixed $condition
     * @internal
     */
    public function __construct(
        private MetricQuery $query,
        private RuleMood $mood,
        private MetricComparison $comparison,
        private int|float|string $expected,
        private Closure $condition,
        private ?string $rationale = null,
    ) {
    }

    public function because(string $rationale): self
    {
        RuleMetadata::validateRationale($rationale);

        return new self($this->query, $this->mood, $this->comparison, $this->expected, $this->condition, $rationale);
    }

    public function check(?CheckOptions $options = null): array
    {
        $rule = new RuleMetadata(
            'metrics.' . $this->query->definition->id . '.' . $this->comparison->value,
            $this->rationale,
        );

        return CheckLog::run(
            $options,
            $rule->id,
            fn (CheckOptions $resolved): array => $this->evaluate($resolved, $rule),
        );
    }

    /** @return list<Violation> */
    private function evaluate(CheckOptions $options, RuleMetadata $rule): array
    {
        return SelectionCheck::evaluate(
            $this->query->evaluate($options),
            $rule,
            $options,
            fn (array $results): array => MetricAssertions::gather(
                $results,
                $this->condition,
                $rule,
                $this->comparison,
                $this->expected,
                $this->mood,
            ),
        );
    }
}
