<?php

declare(strict_types=1);

namespace ArchUnitPHP\Tests\Unit\Graph;

use ArchUnitPHP\Common\Error\UserError;
use ArchUnitPHP\Common\Projection\DependencyEvidence;
use ArchUnitPHP\Common\Projection\Edge;
use ArchUnitPHP\Common\Projection\ImportKind;
use ArchUnitPHP\Common\Projection\TargetKind;
use ArchUnitPHP\Graph\GraphSnapshot;
use ArchUnitPHP\Graph\SnapshotEdge;
use ArchUnitPHP\Graph\SnapshotNode;
use ArchUnitPHP\Graph\SnapshotNodeKind;
use PHPUnit\Framework\TestCase;

final class GraphSnapshotTest extends TestCase
{
    public function testGraphQueriesTerminateOnCyclesAndPreserveInducedEdges(): void
    {
        $graph = $this->graph();
        self::assertSame(['A.php', 'B.php', 'C.php', 'D.php', 'Isolated.php'], self::labels($graph));
        self::assertSame(['A.php', 'B.php', 'C.php'], self::labels($graph->focus('B.php')));
        self::assertSame(3, count($graph->focus('B.php')->edges));
        self::assertSame(['A.php', 'B.php', 'C.php', 'D.php'], self::labels($graph->reachableFrom('A.php')));
        self::assertSame(['A.php', 'B.php', 'C.php'], self::labels($graph->dependentsOf('C.php')));
        self::assertSame(['A.php', 'C.php', 'D.php', 'Isolated.php'], self::labels($graph->excluding('B.php')));
        self::assertSame(['Isolated.php'], self::labels($graph->reachableFrom('Isolated.php')));
        self::assertSame([], $graph->focus('missing')->nodes);
        self::assertSame(['A.php', 'B.php', 'C.php', 'D.php', 'Isolated.php'], self::labels($graph));
    }

    public function testIdenticalLabelsWithDifferentKindsRemainDistinctAndParallelEdgesMerge(): void
    {
        $file = new SnapshotNode(SnapshotNodeKind::File, 'A.php', ['A.php']);
        $external = new SnapshotNode(SnapshotNodeKind::Unresolved, 'A.php');
        $graph = new GraphSnapshot([$external, $file], [
            new SnapshotEdge($file->id, $external->id, [
                new Edge('A.php', 'A.php', TargetKind::Unresolved, [
                    new DependencyEvidence(ImportKind::FunctionCall, 2),
                ]),
            ]),
            new SnapshotEdge($file->id, $external->id, [
                new Edge('A.php', 'A.php', TargetKind::Unresolved, [
                    new DependencyEvidence(ImportKind::FunctionCall, 1),
                ]),
            ]),
        ]);
        self::assertSame(['internal-file:A.php', 'unresolved:A.php'], array_map(
            static fn (SnapshotNode $node): string => $node->id,
            $graph->nodes,
        ));
        self::assertCount(1, $graph->edges);
        self::assertSame([1, 2], array_map(
            static fn (DependencyEvidence $item): ?int => $item->line,
            $graph->edges[0]->evidence[0]->evidence,
        ));
        self::assertCount(1, $graph->excluding('unresolved:**')->nodes);
    }

    public function testUnknownEdgeEndpointIsRejected(): void
    {
        $this->expectException(UserError::class);
        new GraphSnapshot([], [$this->edge('A.php', 'B.php')]);
    }

    private function graph(): GraphSnapshot
    {
        $nodes = array_map(
            static fn (string $file): SnapshotNode => new SnapshotNode(SnapshotNodeKind::File, $file, [$file]),
            ['D.php', 'C.php', 'B.php', 'Isolated.php', 'A.php'],
        );

        return new GraphSnapshot($nodes, [
            $this->edge('C.php', 'A.php'), $this->edge('B.php', 'C.php'), $this->edge('A.php', 'B.php'),
            $this->edge('C.php', 'D.php'),
        ]);
    }

    private function edge(string $source, string $target): SnapshotEdge
    {
        return new SnapshotEdge('internal-file:' . $source, 'internal-file:' . $target, [
            new Edge($source, $target, TargetKind::InternalFile, [new DependencyEvidence(ImportKind::ClassImport, 1)]),
        ]);
    }

    /** @return list<string> */
    private static function labels(GraphSnapshot $graph): array
    {
        return array_map(static fn (SnapshotNode $node): string => $node->label, $graph->nodes);
    }
}
