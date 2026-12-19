<?php

declare(strict_types=1);

namespace ArchUnitPHP\Tests\Unit\Metrics;

use ArchUnitPHP\Common\Error\UserError;
use ArchUnitPHP\Metrics\MetricDefinition;
use ArchUnitPHP\Metrics\MetricValue;
use PHPUnit\Framework\TestCase;

final class MetricValueTest extends TestCase
{
    public function testZeroAndUnavailableAreDifferentValues(): void
    {
        self::assertTrue(MetricValue::available(0)->isAvailable());
        self::assertSame(0.0, MetricValue::available(0.0)->value);
        self::assertFalse(MetricValue::unavailable('Unknown')->isAvailable());
    }

    public function testNonFiniteNumericValuesAreRejected(): void
    {
        $this->expectException(UserError::class);
        MetricValue::available(NAN);
    }

    public function testInvalidMetricNamesAreRejected(): void
    {
        $this->expectException(UserError::class);
        new MetricDefinition('Bad metric name', 'Metric', 'Description', 'count');
    }

    public function testUnavailableResultsNeedAReason(): void
    {
        $this->expectException(UserError::class);
        MetricValue::unavailable('  ');
    }
}
