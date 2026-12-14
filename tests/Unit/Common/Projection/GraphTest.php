<?php

declare(strict_types=1);

namespace ArchUnitPHP\Tests\Unit\Common\Projection;

use ArchUnitPHP\Common\Projection\DependencyEvidence;
use ArchUnitPHP\Common\Projection\Edge;
use ArchUnitPHP\Common\Projection\Graph;
use ArchUnitPHP\Common\Projection\ImportKind;
use ArchUnitPHP\Common\Projection\TargetKind;
use PHPUnit\Framework\TestCase;

final class GraphTest extends TestCase
{
    public function testMergesParallelEdgesAndRetainsOrderedEvidence(): void
    {
        $import = new DependencyEvidence(ImportKind::ClassImport, 5, 'App\\Store');
        $instantiation = new DependencyEvidence(ImportKind::Instantiation, 12, 'App\\Store');
        $reference = new Edge('src\\Api.php', 'src\\Store.php', TargetKind::InternalFile, [$instantiation]);
        $parallel = new Edge('src/Api.php', 'src/Store.php', TargetKind::InternalFile, [$import, $instantiation]);
        $self = new Edge('src\\Store.php', 'src/Store.php', TargetKind::InternalFile, [
            new DependencyEvidence(ImportKind::Self),
        ]);

        $graph = new Graph([$self, $reference, $parallel]);

        self::assertCount(2, $graph);
        self::assertSame($graph->edges, iterator_to_array($graph));
        self::assertSame('src/Api.php', $graph->edges[0]->source);
        self::assertSame('src/Store.php', $graph->edges[0]->target);
        self::assertSame([ImportKind::ClassImport, ImportKind::Instantiation], $graph->edges[0]->importKinds);
        self::assertSame([$import, $instantiation], $graph->edges[0]->evidence);
        self::assertTrue($graph->edges[1]->isSelfEdge());
        self::assertTrue($graph->equals(new Graph([$parallel, $reference, $self])));
        self::assertFalse($graph->equals(new Graph([$reference, $self])));
    }

    public function testDistinguishesExternalAndUnresolvedTargets(): void
    {
        $evidence = [new DependencyEvidence(ImportKind::Instantiation, 8)];
        $package = new Edge('src/Api.php', 'psr/log', TargetKind::ComposerPackage, $evidence);
        $unresolved = new Edge('src/Api.php', 'psr/log', TargetKind::Unresolved, $evidence);
        $platform = new Edge('src/Api.php', 'DateTimeImmutable', TargetKind::PlatformSymbol, $evidence);
        $graph = new Graph([$platform, $unresolved, $package]);

        self::assertCount(3, $graph);
        self::assertTrue($package->isExternal());
        self::assertTrue($platform->isExternal());
        self::assertFalse($unresolved->isExternal());
        self::assertFalse($package->equals($unresolved));
    }

    public function testEvidenceUsesNumericLineOrderingAndByteExactSymbolIdentity(): void
    {
        $evidence = [
            new DependencyEvidence(ImportKind::Require, 10, '12'),
            new DependencyEvidence(ImportKind::Require, 2, '01'),
            new DependencyEvidence(ImportKind::Require, 2, '1'),
        ];
        $edge = new Edge('index.php', 'dependency.php', TargetKind::InternalFile, $evidence);

        self::assertSame([$evidence[1], $evidence[2], $evidence[0]], $edge->evidence);
    }
}
