<?php

declare(strict_types=1);

namespace ArchUnitPHP\Tests\Integration\Slices;

use ArchUnitPHP\ArchUnit;
use ArchUnitPHP\Common\Assertion\EmptyTestViolation;
use ArchUnitPHP\Common\Assertion\ProjectedDependencyViolation;
use ArchUnitPHP\Common\FluentApi\CheckOptions;
use ArchUnitPHP\Common\FluentApi\RuleMood;
use ArchUnitPHP\Common\Projection\Edge;
use ArchUnitPHP\Slices\SliceInfo;
use ArchUnitPHP\Slices\SliceSnapshot;
use ArchUnitPHP\Slices\SliceSource;
use PHPUnit\Framework\TestCase;

final class SliceRulesTest extends TestCase
{
    public function testFolderSlicesAggregateCrossModuleEvidenceAndIgnoreInternalEdges(): void
    {
        $slices = ArchUnit::slices(dirname(__DIR__, 2) . '/Fixtures/Slices')->byFolder('src/Modules');
        $snapshot = $slices->snapshot();
        self::assertSame(['Billing', 'Inventory', 'Orders'], self::names($snapshot));
        self::assertSame(
            ['src/Modules/Orders/CreateOrder.php', 'src/Modules/Orders/Order.php'],
            $snapshot->slices[2]->files,
        );
        self::assertCount(1, $snapshot->graph->edges);
        $edge = $snapshot->graph->edges[0];
        self::assertSame('Orders', $edge->sourceLabel);
        self::assertSame('Billing', $edge->targetLabel);
        self::assertSame(['src/Modules/Orders/CreateOrder.php', 'src/Modules/Orders/Order.php'], array_map(
            static fn (Edge $evidence): string => $evidence->source,
            $edge->cumulatedEdges,
        ));

        $violations = $slices->shouldNot()->dependOnEachOther()->check();
        self::assertCount(1, $violations);
        self::assertInstanceOf(ProjectedDependencyViolation::class, $violations[0]);
        self::assertSame(RuleMood::ShouldNot, $violations[0]->mood);
        self::assertSame([], $slices->should()->dependOnEachOther()->check());
        self::assertSame([], $slices->withName('Inventory', 'Billing')->shouldNot()->dependOnEachOther()->check());

        $orders = $slices->withName('Orders')->inFile('src/Modules/Orders/Order.php');
        self::assertSame([], $orders->should()->dependOnSlices()->withName('Billing')->check());
        self::assertCount(1, $orders->shouldNot()->dependOnSlices()->withName('Billing')->check());
        self::assertCount(1, $orders->should()->dependOnSlices()->withName('Inventory')->check());
        self::assertSame([], $orders->shouldNot()->dependOnSlices()->withName('Inventory')->check());
        self::assertSame(['Orders'], self::names($orders->snapshot()));
    }

    public function testNamespaceAndRegexSlicingUseTheSameProjectFacts(): void
    {
        $source = ArchUnit::slices(dirname(__DIR__, 2) . '/Fixtures/Slices');
        $folders = $source->byFolder('src/Modules')->snapshot();
        $namespaces = $source->byNamespace('FixtureSlices\\Modules')->snapshot();
        $regex = $source->byRegex('~^src/Modules/(?<module>[^/]+)/~', 'module')->snapshot();
        self::assertSame(self::names($folders), self::names($namespaces));
        self::assertSame(self::names($folders), self::names($regex));
        self::assertEquals($folders->graph->edges, $namespaces->graph->edges);
        self::assertEquals($folders->graph->edges, $regex->graph->edges);
    }

    public function testNamespaceSlicesRetainDifferentComponentsInTheSameFile(): void
    {
        $slices = ArchUnit::slices(dirname(__DIR__, 2) . '/Fixtures/Namespaces')
            ->byRegex('~^FixtureNS/([^/]+)~', source: SliceSource::NamespaceName);
        self::assertSame(['Api', 'Domain', 'Utility'], self::names($slices->snapshot()));
        $violations = $slices->withName('Api')->shouldNot()->dependOnSlices()->withName('Domain')->check();
        self::assertCount(1, $violations);
        self::assertInstanceOf(ProjectedDependencyViolation::class, $violations[0]);
        self::assertSame('Multiple.php', $violations[0]->dependency->cumulatedEdges[0]->source);
        self::assertSame('Multiple.php', $violations[0]->dependency->cumulatedEdges[0]->target);
    }

    public function testEmptyMappingsAndSelectorsFollowTheEmptyTestContract(): void
    {
        $source = ArchUnit::slices(dirname(__DIR__, 2) . '/Fixtures/Slices');
        $emptyMapping = $source->byFolder('missing')->shouldNot()->dependOnEachOther();
        $emptySelector = $source->byFolder('src/Modules')->withName('Missing')->should()->dependOnEachOther();
        foreach ([$emptyMapping, $emptySelector] as $rule) {
            self::assertInstanceOf(EmptyTestViolation::class, $rule->check()[0]);
            self::assertSame([], $rule->check(new CheckOptions(allowEmptyTests: true)));
        }
    }

    /** @return list<string> */
    private static function names(SliceSnapshot $snapshot): array
    {
        return array_map(static fn (SliceInfo $slice): string => $slice->name, $snapshot->slices);
    }
}
