<?php

declare(strict_types=1);

namespace ArchUnitPHP\Tests\Unit\Metrics;

use ArchUnitPHP\Metrics\CouplingInput;
use ArchUnitPHP\Metrics\CouplingMetric;
use ArchUnitPHP\Metrics\MetricValue;
use PHPUnit\Framework\TestCase;

final class CouplingMetricTest extends TestCase
{
    public function testAllGraphMetricsUseDistinctNeighborsAndKnownRatios(): void
    {
        $input = new CouplingInput(['B', 'A', 'A'], ['C', 'C']);
        $abstractness = MetricValue::available(0.25);
        self::assertSame(['A', 'B'], $input->incoming);
        self::assertSame(2, CouplingMetric::AfferentCoupling->calculate($input)->value);
        self::assertSame(1, CouplingMetric::EfferentCoupling->calculate($input)->value);
        $instability = CouplingMetric::Instability->calculate($input)->value;
        $distance = CouplingMetric::Distance->calculate($input, $abstractness)->value;
        $pain = CouplingMetric::ZoneOfPainDistance->calculate($input, $abstractness)->value;
        self::assertNotNull($instability);
        self::assertNotNull($distance);
        self::assertNotNull($pain);
        self::assertEqualsWithDelta(1 / 3, $instability, 0.000001);
        self::assertSame(0.25, CouplingMetric::Abstractness->calculate($input, $abstractness)->value);
        self::assertEqualsWithDelta(5 / 12, $distance, 0.000001);
        self::assertEqualsWithDelta(5 / 12, $pain, 0.000001);
        self::assertSame(0.0, CouplingMetric::ZoneOfUselessnessDistance->calculate($input, $abstractness)->value);
        $above = new CouplingInput([], ['C']);
        self::assertSame(0.25, CouplingMetric::ZoneOfUselessnessDistance->calculate($above, $abstractness)->value);
    }

    public function testIncompleteAndIsolatedInputsAreExplicitlyUnavailable(): void
    {
        $isolated = new CouplingInput([], []);
        self::assertSame(0, CouplingMetric::AfferentCoupling->calculate($isolated)->value);
        self::assertFalse(CouplingMetric::Instability->calculate($isolated)->isAvailable());
        $incomplete = new CouplingInput(['A'], ['B'], incomingComplete: false);
        self::assertFalse(CouplingMetric::AfferentCoupling->calculate($incomplete)->isAvailable());
        self::assertSame(1, CouplingMetric::EfferentCoupling->calculate($incomplete)->value);
        self::assertFalse(CouplingMetric::Instability->calculate($incomplete)->isAvailable());
        $permissive = new CouplingInput(['A'], ['B'], incomingComplete: false, allowPartial: true);
        self::assertSame(0.5, CouplingMetric::Instability->calculate($permissive)->value);
    }
}
