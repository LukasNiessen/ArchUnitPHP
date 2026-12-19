<?php

declare(strict_types=1);

namespace ArchUnitPHP\Metrics;

use ArchUnitPHP\Common\Assertion\RuleMetadata;
use ArchUnitPHP\Common\FluentApi\RuleMood;
use Throwable;

/** @internal Pure threshold rule evaluation over measured values. */
final class MetricAssertions
{
    /**
     * @param list<MetricResult> $results
     * @param callable(int|float): mixed $condition
     * @return list<MetricViolation>
     */
    public static function gather(
        array $results,
        callable $condition,
        RuleMetadata $rule,
        MetricComparison $comparison,
        int|float|string $expected,
        RuleMood $mood,
    ): array {
        $violations = [];
        foreach ($results as $result) {
            $value = $result->measurement->value;
            if ($value === null || !$mood->accepts(self::evaluate($result, $value, $condition))) {
                $violations[] = new MetricViolation($rule, $result, $comparison, $expected, $mood);
            }
        }

        return $violations;
    }

    /** @param callable(int|float): mixed $condition */
    private static function evaluate(MetricResult $result, int|float $value, callable $condition): bool
    {
        try {
            $accepted = $condition($value);
        } catch (Throwable $error) {
            throw new CustomMetricError(
                'The metric threshold predicate threw an exception.',
                $result->metric->id,
                $result->subject->scope,
                $result->subject->name,
                $error,
            );
        }
        if (!is_bool($accepted)) {
            throw new CustomMetricError(
                'A metric threshold predicate must return a boolean.',
                $result->metric->id,
                $result->subject->scope,
                $result->subject->name,
            );
        }

        return $accepted;
    }
}
