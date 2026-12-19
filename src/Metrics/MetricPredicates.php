<?php

declare(strict_types=1);

namespace ArchUnitPHP\Metrics;

use ArchUnitPHP\Common\Error\UserError;
use ArchUnitPHP\Common\FluentApi\RuleMood;
use Closure;

final readonly class MetricPredicates
{
    /** @internal */
    public function __construct(private MetricQuery $query, private RuleMood $mood)
    {
    }

    public function beBelow(int|float $value): MetricThresholdRule
    {
        return $this->numeric(MetricComparison::Below, $value);
    }

    public function beAbove(int|float $value): MetricThresholdRule
    {
        return $this->numeric(MetricComparison::Above, $value);
    }

    public function be(int|float $value): MetricThresholdRule
    {
        return $this->numeric(MetricComparison::Equal, $value);
    }

    public function beBelowOrEqual(int|float $value): MetricThresholdRule
    {
        return $this->numeric(MetricComparison::BelowOrEqual, $value);
    }

    public function beAboveOrEqual(int|float $value): MetricThresholdRule
    {
        return $this->numeric(MetricComparison::AboveOrEqual, $value);
    }

    /** @param callable(int|float): mixed $condition Must return bool. */
    public function satisfy(callable $condition, string $description): MetricThresholdRule
    {
        if (trim($description) === '' || str_contains($description, "\0") || preg_match('//u', $description) !== 1) {
            throw new UserError('A metric predicate threshold requires a non-empty UTF-8 description.');
        }

        return new MetricThresholdRule(
            $this->query,
            $this->mood,
            MetricComparison::Predicate,
            $description,
            Closure::fromCallable($condition),
        );
    }

    private function numeric(MetricComparison $comparison, int|float $value): MetricThresholdRule
    {
        if (is_float($value) && !is_finite($value)) {
            throw new UserError('A metric threshold must be finite.');
        }

        return new MetricThresholdRule(
            $this->query,
            $this->mood,
            $comparison,
            $value,
            static fn (int|float $actual): bool => $comparison->accepts($actual, $value),
        );
    }
}
