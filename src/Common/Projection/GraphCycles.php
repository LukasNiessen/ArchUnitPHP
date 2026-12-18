<?php

declare(strict_types=1);

namespace ArchUnitPHP\Common\Projection;

use ArchUnitPHP\Common\Projection\Cycles\DirectedGraph;
use ArchUnitPHP\Common\Projection\Cycles\JohnsonCycles;
use ArchUnitPHP\Common\Projection\Cycles\TarjanScc;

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
}
