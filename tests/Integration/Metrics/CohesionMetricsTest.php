<?php

declare(strict_types=1);

namespace ArchUnitPHP\Tests\Integration\Metrics;

use ArchUnitPHP\ArchUnit;
use ArchUnitPHP\Metrics\CohesionMetric;
use PHPUnit\Framework\TestCase;

final class CohesionMetricsTest extends TestCase
{
    public function testDeclaredClassAndTraitCohesionMatchesHandCalculatedValues(): void
    {
        $selection = ArchUnit::metrics(dirname(__DIR__, 2) . '/Fixtures/Cohesion')->forTypes();
        $expected = [
            'Coherent' => [0, 0.0],
            'Split' => [1, 1.0],
            'Partial' => [1, 0.75],
            'CohesiveTrait' => [0, 0.0],
            'CallChain' => [1, 0.5],
        ];
        foreach ($expected as $type => [$ck, $hs]) {
            $subject = $selection->withName('FixtureCohesion\\' . $type);
            $pairs = $subject->metric(CohesionMetric::ChidamberKemerer)->results();
            $normalized = $subject->metric(CohesionMetric::HendersonSellers)->results();
            self::assertCount(1, $pairs);
            self::assertSame($ck, $pairs[0]->measurement->value, $type);
            self::assertCount(1, $normalized);
            self::assertSame($hs, $normalized[0]->measurement->value, $type);
        }

        $partial = $selection->withName('**\\Partial')->metric(CohesionMetric::HendersonSellers)->results()[0];
        self::assertNotNull($partial->subject->cohesion);
        self::assertSame(['a', 'b'], $partial->subject->cohesion->properties);
        self::assertSame(
            ['reada' => ['a'], 'readb' => ['b'], 'writea' => ['a']],
            $partial->subject->cohesion->methodProperties,
        );
    }

    public function testDynamicPropertiesUnresolvedCallsAndMagicReturnUnavailableReasons(): void
    {
        $selection = ArchUnit::metrics(dirname(__DIR__, 2) . '/Fixtures/Cohesion')->forTypes();
        $dynamic = $selection->withName('**\\Dynamic')->metric(CohesionMetric::ChidamberKemerer)->results()[0];
        self::assertFalse($dynamic->measurement->isAvailable());
        self::assertNotNull($dynamic->measurement->reason);
        self::assertStringContainsString('dynamic instance property', $dynamic->measurement->reason);
        self::assertStringContainsString('unresolved instance method', $dynamic->measurement->reason);
        $magic = $selection->withName('**\\Magic')->metric(CohesionMetric::HendersonSellers)->results()[0];
        self::assertNotNull($magic->measurement->reason);
        self::assertStringContainsString('magic property access', $magic->measurement->reason);
    }

    public function testUnsupportedScopesAndTypesDoNotProduceZeroCohesion(): void
    {
        $metrics = ArchUnit::metrics(dirname(__DIR__, 2) . '/Fixtures/Metrics');
        self::assertFalse($metrics->metric(CohesionMetric::ChidamberKemerer)->results()[0]->measurement->isAvailable());
        $contract = $metrics->forTypes()->withName('**\\Contract')
            ->metric(CohesionMetric::HendersonSellers)->results()[0];
        self::assertFalse($contract->measurement->isAvailable());
        self::assertSame('LCOM requires a named class or trait subject.', $contract->measurement->reason);
    }
}
