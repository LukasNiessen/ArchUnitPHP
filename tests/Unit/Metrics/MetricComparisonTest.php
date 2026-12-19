<?php

declare(strict_types=1);

namespace ArchUnitPHP\Tests\Unit\Metrics;

use ArchUnitPHP\Common\Error\UserError;
use ArchUnitPHP\Metrics\MetricComparison;
use PHPUnit\Framework\TestCase;

final class MetricComparisonTest extends TestCase
{
    public function testEveryNumericBoundaryUsesExactComparison(): void
    {
        self::assertTrue(MetricComparison::Below->accepts(3, 4));
        self::assertFalse(MetricComparison::Below->accepts(4, 4));
        self::assertTrue(MetricComparison::Above->accepts(5, 4));
        self::assertFalse(MetricComparison::Above->accepts(4, 4));
        self::assertTrue(MetricComparison::Equal->accepts(4, 4.0));
        self::assertFalse(MetricComparison::Equal->accepts(4, 4.00000000001));
        self::assertTrue(MetricComparison::BelowOrEqual->accepts(4.0, 4));
        self::assertFalse(MetricComparison::BelowOrEqual->accepts(4.01, 4));
        self::assertTrue(MetricComparison::AboveOrEqual->accepts(4, 4.0));
        self::assertFalse(MetricComparison::AboveOrEqual->accepts(3.99, 4));
        self::assertTrue(MetricComparison::Above->accepts(-2, -2.5));
        self::assertTrue(MetricComparison::Below->accepts(-2.5, -2));
    }

    public function testLargeIntegersAreNotRoundedWhenComparedWithFloats(): void
    {
        self::assertTrue(MetricComparison::Below->accepts(PHP_INT_MAX, -(float) PHP_INT_MIN));
        self::assertFalse(MetricComparison::Equal->accepts(PHP_INT_MAX, -(float) PHP_INT_MIN));
        self::assertTrue(MetricComparison::Equal->accepts(PHP_INT_MIN, (float) PHP_INT_MIN));
    }

    public function testNonFiniteComparisonsAreInvalid(): void
    {
        $this->expectException(UserError::class);
        MetricComparison::Above->accepts(NAN, 1);
    }
}
