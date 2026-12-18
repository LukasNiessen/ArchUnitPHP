<?php

declare(strict_types=1);

namespace ArchUnitPHP\Common\Projection;

use ArchUnitPHP\Common\Projection\Cycles\DirectedGraph;
use ArchUnitPHP\Common\Projection\Cycles\JohnsonCycles;
use ArchUnitPHP\Common\Projection\Cycles\TarjanScc;
use ArchUnitPHP\Common\Error\UserError;

final class GraphCycles
{
    /** @return list<list<string>> */
    public static function stronglyConnectedComponents(ProjectedGraph $graph): array
    {
        $directed = DirectedGraph::fromProjection($graph, includeSelfLoops: false);
        $components = [];
        foreach (TarjanScc::find($directed->adjacency) as $component) {
            $components[] = array_map(static fn (int $node): string => $directed->labels[$node], $component);
        }

        return $components;
    }

    public static function enumerate(ProjectedGraph $graph, ?CycleOptions $options = null): CycleResult
    {
        $options ??= new CycleOptions();

        return JohnsonCycles::enumerate(
            DirectedGraph::fromProjection($graph, $options->includeSelfLoops),
            $options->maxCycles,
        );
    }

    /** @return list<CycleWitness> */
    public static function witnesses(ProjectedGraph $graph, CycleResult $result): array
    {
        $bySource = [];
        foreach ($graph->edges as $edge) {
            $bySource[$edge->sourceLabel][$edge->targetLabel] = $edge;
        }

        $witnesses = [];
        foreach ($result->cycles as $cycle) {
            $edges = [];
            for ($index = 1; $index < count($cycle); $index++) {
                $edges[] = $bySource[$cycle[$index - 1]][$cycle[$index]]
                    ?? throw new UserError('A cycle must refer to existing projected dependencies.');
            }
            if ($edges === []) {
                throw new UserError('A cycle needs at least one dependency.');
            }
            $witnesses[] = new CycleWitness($edges);
        }

        return $witnesses;
    }
}
