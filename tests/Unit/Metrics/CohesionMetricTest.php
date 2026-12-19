<?php

declare(strict_types=1);

namespace ArchUnitPHP\Tests\Unit\Metrics;

use ArchUnitPHP\Metrics\CohesionInput;
use ArchUnitPHP\Metrics\CohesionMetric;
use PHPUnit\Framework\TestCase;

final class CohesionMetricTest extends TestCase
{
    public function testThePairAndNormalizedFormulasMatchHandCalculation(): void
    {
        $input = new CohesionInput(['a', 'b', 'c'], ['x' => ['a'], 'y' => ['b'], 'z' => ['c']]);
        self::assertSame(3, CohesionMetric::ChidamberKemerer->calculate($input)->value);
        self::assertSame(1.0, CohesionMetric::HendersonSellers->calculate($input)->value);

        $unused = new CohesionInput(['a'], ['x' => [], 'y' => []]);
        self::assertSame(1, CohesionMetric::ChidamberKemerer->calculate($unused)->value);
        self::assertSame(2.0, CohesionMetric::HendersonSellers->calculate($unused)->value);
    }

    public function testUndefinedDenominatorsAndIncompleteInputRemainUnavailable(): void
    {
        foreach (CohesionMetric::cases() as $metric) {
            self::assertFalse($metric->calculate(new CohesionInput([], ['x' => [], 'y' => []]))->isAvailable());
            self::assertFalse($metric->calculate(new CohesionInput(['a'], ['x' => ['a']]))->isAvailable());
            $input = new CohesionInput(['a'], ['x' => [], 'y' => ['a']], ['Dynamic access.']);
            self::assertSame('Dynamic access.', $metric->calculate($input)->reason);
        }
    }
}
