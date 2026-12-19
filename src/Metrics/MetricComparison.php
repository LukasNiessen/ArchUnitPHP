<?php

declare(strict_types=1);

namespace ArchUnitPHP\Metrics;

use ArchUnitPHP\Common\Error\UserError;

enum MetricComparison: string
{
    case Below = 'below';
    case Above = 'above';
    case Equal = 'equal';
    case BelowOrEqual = 'below-or-equal';
    case AboveOrEqual = 'above-or-equal';
    case Predicate = 'predicate';

    public function accepts(int|float $actual, int|float $expected): bool
    {
        $order = self::compare($actual, $expected);

        return match ($this) {
            self::Below => $order < 0,
            self::Above => $order > 0,
            self::Equal => $order === 0,
            self::BelowOrEqual => $order <= 0,
            self::AboveOrEqual => $order >= 0,
            self::Predicate => throw new UserError('A predicate requires a callback.'),
        };
    }

    private static function compare(int|float $left, int|float $right): int
    {
        if ((is_float($left) && !is_finite($left)) || (is_float($right) && !is_finite($right))) {
            throw new UserError('Metric comparisons require finite values.');
        }
        if (is_int($left) && is_float($right)) {
            return self::compareIntegerToFloat($left, $right);
        }
        if (is_float($left) && is_int($right)) {
            return -self::compareIntegerToFloat($right, $left);
        }

        return $left <=> $right;
    }

    private static function compareIntegerToFloat(int $integer, float $decimal): int
    {
        // Avoid coercing a large integer to a rounded floating-point value before comparison.
        if ($decimal >= -(float) PHP_INT_MIN) {
            return -1;
        }
        if ($decimal < (float) PHP_INT_MIN) {
            return 1;
        }
        $whole = (int) $decimal;

        return ($integer <=> $whole) ?: ((float) $whole <=> $decimal);
    }
}
