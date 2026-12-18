<?php

declare(strict_types=1);

namespace ArchUnitPHP\Tests\Unit\Common\Projection;

use ArchUnitPHP\Common\Projection\DependencyEvidence;
use ArchUnitPHP\Common\Projection\Edge;
use ArchUnitPHP\Common\Projection\Graph;
use ArchUnitPHP\Common\Projection\GraphMappers;
use ArchUnitPHP\Common\Projection\GraphProjector;
use ArchUnitPHP\Common\Projection\ImportKind;
use ArchUnitPHP\Common\Projection\MappedEdge;
use ArchUnitPHP\Common\Projection\TargetKind;
use PHPUnit\Framework\TestCase;

final class GraphMappersTest extends TestCase
{
    public function testFolderAndPackageViewsPreserveEvidence(): void
    {
        $evidence = [new DependencyEvidence(ImportKind::TypeReference, 3)];
        $a = new Edge('src\\Api\\A.php', 'src/Core/B.php', TargetKind::InternalFile, $evidence);
        $b = new Edge('src/Api/C.php', 'src/Core/D.php', TargetKind::InternalFile, $evidence);
        $external = new Edge('src/Api/A.php', 'vendor/library', TargetKind::ComposerPackage, $evidence);
        $graph = new Graph([$a, $b, $external]);

        $folders = GraphProjector::project($graph, GraphMappers::perFolder());
        self::assertCount(1, $folders->edges);
        self::assertSame('src/Api', $folders->edges[0]->sourceLabel);
        self::assertSame('src/Core', $folders->edges[0]->targetLabel);
        self::assertSame([$a, $b], $folders->edges[0]->cumulatedEdges);
        $packages = GraphProjector::project($graph, GraphMappers::externalPackages());
        self::assertCount(1, $packages->edges);
        self::assertSame('vendor/library', $packages->edges[0]->targetLabel);
        self::assertSame([$external], $packages->edges[0]->cumulatedEdges);
    }

    public function testComposedMappingStopsAfterANullResult(): void
    {
        $edge = new Edge('A.php', 'B.php', TargetKind::InternalFile, [new DependencyEvidence(ImportKind::ClassImport)]);
        $calls = 0;
        $map = GraphMappers::compose(
            GraphMappers::perFile(static fn (string $path): ?string => $path === 'B.php' ? null : $path),
            static function (MappedEdge $mapped) use (&$calls): MappedEdge {
                $calls++;

                return $mapped;
            },
        );
        self::assertNull($map($edge));
        self::assertSame(0, $calls);
    }
}
