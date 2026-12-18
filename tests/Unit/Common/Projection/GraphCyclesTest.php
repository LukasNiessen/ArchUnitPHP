<?php

declare(strict_types=1);

namespace ArchUnitPHP\Tests\Unit\Common\Projection;

use ArchUnitPHP\Common\Projection\CycleOptions;
use ArchUnitPHP\Common\Projection\DependencyEvidence;
use ArchUnitPHP\Common\Projection\Edge;
use ArchUnitPHP\Common\Projection\Graph;
use ArchUnitPHP\Common\Projection\GraphCycles;
use ArchUnitPHP\Common\Projection\GraphMappers;
use ArchUnitPHP\Common\Projection\GraphProjector;
use ArchUnitPHP\Common\Projection\ImportKind;
use ArchUnitPHP\Common\Projection\ProjectedGraph;
use ArchUnitPHP\Common\Projection\TargetKind;
use PHPUnit\Framework\TestCase;

final class GraphCyclesTest extends TestCase
{
    public function testComponentsAndSelfLoopPolicy(): void
    {
        $graph = self::graph(['A', 'B', 'C', 'D', 'E'], [['A', 'B'], ['B', 'A'], ['B', 'C'], ['C', 'C']]);

        self::assertSame([['A', 'B'], ['C'], ['D'], ['E']], GraphCycles::stronglyConnectedComponents($graph));
        self::assertSame([['A', 'B', 'A']], GraphCycles::enumerate($graph)->cycles);
        self::assertSame(
            [['A', 'B', 'A'], ['C', 'C']],
            GraphCycles::enumerate($graph, new CycleOptions(includeSelfLoops: true))->cycles,
        );
    }

    public function testEveryThreeNodeGraphMatchesAnIndependentCycleOracle(): void
    {
        $vertices = ['A', 'B', 'C'];
        $possible = [['A', 'B'], ['A', 'C'], ['B', 'A'], ['B', 'C'], ['C', 'A'], ['C', 'B']];
        $candidateCycles = [
            ['A', 'B', 'A'], ['A', 'B', 'C', 'A'], ['A', 'C', 'A'], ['A', 'C', 'B', 'A'], ['B', 'C', 'B'],
        ];
        for ($mask = 0; $mask < (1 << count($possible)); $mask++) {
            $pairs = [];
            foreach ($possible as $index => $pair) {
                if (($mask & (1 << $index)) !== 0) {
                    $pairs[] = $pair;
                }
            }

            $expected = [];
            // A simple cycle of three vertices has either two or three distinct labels.
            foreach ($candidateCycles as $cycle) {
                $valid = true;
                for ($index = 1; $index < count($cycle); $index++) {
                    if (!in_array([$cycle[$index - 1], $cycle[$index]], $pairs, true)) {
                        $valid = false;
                    }
                }
                if ($valid) {
                    $expected[] = $cycle;
                }
            }

            $result = GraphCycles::enumerate(self::graph($vertices, array_reverse($pairs)));
            self::assertSame($expected, $result->cycles, 'graph mask ' . $mask);
            self::assertFalse($result->truncated);
        }
    }

    public function testLimitsDistinguishTruncationFromAnExactFit(): void
    {
        $graph = self::graph(
            ['A', 'B', 'C'],
            [['A', 'B'], ['A', 'C'], ['B', 'A'], ['B', 'C'], ['C', 'A'], ['C', 'B']],
        );
        $all = GraphCycles::enumerate($graph, new CycleOptions(maxCycles: 5));
        $limited = GraphCycles::enumerate($graph, new CycleOptions(maxCycles: 2));

        self::assertCount(5, $all->cycles);
        self::assertFalse($all->truncated);
        self::assertSame(array_slice($all->cycles, 0, 2), $limited->cycles);
        self::assertTrue($limited->truncated);
    }

    public function testLongAcyclicGraphAndDistinctNumericLabels(): void
    {
        $labels = ['01', '1'];
        $pairs = [['01', '1']];
        $previous = '1';
        for ($index = 2; $index < 800; $index++) {
            $next = 'file-' . $index;
            $labels[] = $next;
            $pairs[] = [$previous, $next];
            $previous = $next;
        }

        $graph = self::graph($labels, $pairs);
        self::assertCount(800, GraphCycles::stronglyConnectedComponents($graph));
        self::assertSame([], GraphCycles::enumerate($graph)->cycles);
    }

    /**
     * @param list<string> $labels
     * @param list<array{string, string}> $pairs
     */
    private static function graph(array $labels, array $pairs): ProjectedGraph
    {
        $edges = [];
        foreach ($labels as $label) {
            $edges[] = new Edge($label, $label, TargetKind::InternalFile, [new DependencyEvidence(ImportKind::Self)]);
        }
        foreach ($pairs as [$source, $target]) {
            $edges[] = new Edge($source, $target, TargetKind::InternalFile, [
                new DependencyEvidence(ImportKind::Require),
            ]);
        }

        return GraphProjector::project(new Graph($edges), GraphMappers::perInternalEdge(), includeSelfEdges: true);
    }
}
