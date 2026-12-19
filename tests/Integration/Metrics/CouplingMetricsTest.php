<?php

declare(strict_types=1);

namespace ArchUnitPHP\Tests\Integration\Metrics;

use ArchUnitPHP\ArchUnit;
use ArchUnitPHP\Common\FluentApi\CheckOptions;
use ArchUnitPHP\Common\FluentApi\ExtractionStrictness;
use ArchUnitPHP\Metrics\CouplingMetric;
use ArchUnitPHP\Metrics\MetricScope;
use ArchUnitPHP\Metrics\StructuralMetric;
use ArchUnitPHP\Slices\SliceMapping;
use PHPUnit\Framework\TestCase;

final class CouplingMetricsTest extends TestCase
{
    public function testFileCouplingCountsDistinctDependenciesRatherThanReferences(): void
    {
        $files = ArchUnit::metrics(dirname(__DIR__, 2) . '/Fixtures/Layers')->forFiles();
        $api = $files->inFile('src/Api/Endpoint.php');
        self::assertSame(2, $api->metric(CouplingMetric::EfferentCoupling)->results()[0]->measurement->value);
        self::assertSame(0, $api->metric(CouplingMetric::AfferentCoupling)->results()[0]->measurement->value);
        self::assertSame(1.0, $api->metric(CouplingMetric::Instability)->results()[0]->measurement->value);
        $repository = $files->inFile('src/Infrastructure/Repository.php');
        self::assertSame(0.5, $repository->metric(CouplingMetric::Instability)->results()[0]->measurement->value);
        $isolated = $files->inFolder('src/Support');
        self::assertFalse($isolated->metric(CouplingMetric::Instability)->results()[0]->measurement->isAvailable());
        self::assertFalse($api->metric(CouplingMetric::Abstractness)->results()[0]->measurement->isAvailable());
    }

    public function testNamespaceAbstractnessAndDistanceUseNamedClassAndInterfaceDeclarations(): void
    {
        $metrics = ArchUnit::metrics(dirname(__DIR__, 2) . '/Fixtures/Coupling')->forNamespaces();
        $api = $metrics->withName('FixtureCoupling\\Api');
        $abstractness = $api->metric(CouplingMetric::Abstractness)->results()[0];
        self::assertSame(1, $abstractness->subject->count(StructuralMetric::AbstractClassCount));
        self::assertNotNull($abstractness->measurement->value);
        self::assertEqualsWithDelta(2 / 3, $abstractness->measurement->value, 0.000001);
        $distance = $api->metric(CouplingMetric::Distance)->results()[0]->measurement->value;
        self::assertNotNull($distance);
        self::assertEqualsWithDelta(1 / 3, $distance, 0.000001);
        $infra = $metrics->withName('**\\Infrastructure');
        self::assertSame(0.0, $infra->metric(CouplingMetric::Distance)->results()[0]->measurement->value);
    }

    public function testSliceMetricsReuseFolderAndNamespaceMappingMembership(): void
    {
        $metrics = ArchUnit::metrics(dirname(__DIR__, 2) . '/Fixtures/Slices');
        $orders = $metrics->forSlices(SliceMapping::byFolder('src/Modules'))->withName('Orders');
        $ce = $orders->metric(CouplingMetric::EfferentCoupling)->results()[0];
        self::assertSame(MetricScope::Slice, $ce->subject->scope);
        self::assertSame(1, $ce->measurement->value);
        self::assertNotNull($ce->subject->coupling);
        self::assertSame(['Billing'], $ce->subject->coupling->outgoing);
        $namespaces = ArchUnit::metrics(dirname(__DIR__, 2) . '/Fixtures/Namespaces')
            ->forSlices(SliceMapping::byNamespace('FixtureNS'));
        $domain = $namespaces->withName('Domain')->metric(StructuralMetric::NamedTypeCount)->results()[0];
        self::assertSame(2, $domain->measurement->value);
        self::assertSame(['FixtureNS\\Domain'], $domain->subject->namespaces);
        $api = $namespaces->withName('Api')->metric(CouplingMetric::EfferentCoupling)->results()[0];
        self::assertSame(2, $api->measurement->value);
        self::assertSame(0, $api->subject->count(StructuralMetric::NamedTypeCount));
    }

    public function testPackageScopeAndUnresolvedCouplingPolicy(): void
    {
        $metrics = ArchUnit::metrics(dirname(__DIR__, 2) . '/Fixtures/Targets');
        $package = $metrics->forPackages();
        $strict = $package->metric(CouplingMetric::EfferentCoupling)->results()[0];
        self::assertSame('archunitphp-fixtures/targets', $strict->subject->name);
        self::assertFalse($strict->measurement->isAvailable());
        $permissive = new CheckOptions(strictness: ExtractionStrictness::Permissive);
        $observedPackage = $package->metric(CouplingMetric::EfferentCoupling)->results($permissive)[0];
        self::assertSame(1, $observedPackage->measurement->value);
        $source = $metrics->forFiles()->inFile('src/Consumer.php');
        self::assertFalse($source->metric(CouplingMetric::EfferentCoupling)->results()[0]->measurement->isAvailable());
        $island = $metrics->forFiles()->inFile('src/Island.php');
        self::assertSame(0, $island->metric(CouplingMetric::EfferentCoupling)->results()[0]->measurement->value);
        self::assertFalse($island->metric(CouplingMetric::AfferentCoupling)->results()[0]->measurement->isAvailable());
        $observedIsland = $island->metric(CouplingMetric::AfferentCoupling)->results($permissive)[0];
        self::assertSame(0, $observedIsland->measurement->value);
    }
}
