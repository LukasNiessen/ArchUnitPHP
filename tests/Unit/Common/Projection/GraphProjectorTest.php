<?php

declare(strict_types=1);

namespace ArchUnitPHP\Tests\Unit\Common\Projection;

use ArchUnitPHP\Common\Projection\DependencyEvidence;
use ArchUnitPHP\Common\Projection\Edge;
use ArchUnitPHP\Common\Projection\Graph;
use ArchUnitPHP\Common\Projection\GraphProjector;
use ArchUnitPHP\Common\Projection\ImportKind;
use ArchUnitPHP\Common\Projection\MappedEdge;
use ArchUnitPHP\Common\Projection\ProjectedNode;
use ArchUnitPHP\Common\Projection\TargetKind;
use PHPUnit\Framework\TestCase;

final class GraphProjectorTest extends TestCase
{
    public function testGroupsEdgesRetainsIsolatedNodesAndDropsNullMappings(): void
    {
        $first = $this->edge('01/A.php', '1/B.php', ImportKind::Implementation);
        $second = $this->edge('01/C.php', '1/B.php', ImportKind::TraitUse);
        $within = $this->edge('1/B.php', '1/D.php', ImportKind::ClassImport);
        $isolated = $this->edge('3/E.php', '3/E.php', ImportKind::Self);
        $discarded = $this->edge('excluded/F.php', 'excluded/F.php', ImportKind::Self);
        $graph = new Graph([$second, $isolated, $discarded, $first, $within]);
        $map = static fn (Edge $edge): ?MappedEdge => str_starts_with($edge->source, 'excluded/')
            ? null
            : new MappedEdge(dirname($edge->source), dirname($edge->target));

        $projected = GraphProjector::project($graph, $map);

        self::assertSame(
            ['01', '1', '3'],
            array_map(static fn (ProjectedNode $node): string => $node->label, $projected->nodes),
        );
        self::assertCount(1, $projected->edges);
        self::assertSame([$first, $second], $projected->edges[0]->cumulatedEdges);
        self::assertSame($projected->edges, $projected->nodes[0]->outgoing);
        self::assertSame($projected->edges, $projected->nodes[1]->incoming);
        self::assertSame([], $projected->nodes[2]->incoming);
        self::assertSame([], $projected->nodes[2]->outgoing);

        $withSelf = GraphProjector::project($graph, $map, includeSelfEdges: true);
        self::assertCount(3, $withSelf->edges);
        self::assertSame([$within], $withSelf->edges[1]->cumulatedEdges);
        self::assertSame([$isolated], $withSelf->edges[2]->cumulatedEdges);
    }

    private function edge(string $source, string $target, ImportKind $kind): Edge
    {
        return new Edge($source, $target, TargetKind::InternalFile, [new DependencyEvidence($kind)]);
    }
}
