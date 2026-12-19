<?php

declare(strict_types=1);

namespace ArchUnitPHP\Metrics;

use ArchUnitPHP\Common\Assertion\RuleMetadata;
use ArchUnitPHP\Common\FluentApi\Checkable;
use ArchUnitPHP\Common\FluentApi\CheckOptions;
use ArchUnitPHP\Common\FluentApi\RuleMood;
use ArchUnitPHP\Common\FluentApi\SelectionCheck;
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
    ) {
    }

    public function check(?CheckOptions $options = null): array
    {
        $options ??= new CheckOptions();
        $rule = new RuleMetadata('metrics.' . $this->query->definition->id . '.' . $this->comparison->value);

        return SelectionCheck::evaluate(
            $this->query->results($options),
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
