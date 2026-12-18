<?php

declare(strict_types=1);

namespace ArchUnitPHP\Common\Projection;

final class GraphProjector
{
    /** @param callable(Edge): ?MappedEdge $map */
    public static function project(Graph $graph, callable $map, bool $includeSelfEdges = false): ProjectedGraph
    {
        $labels = [];
        $grouped = [];
        foreach ($graph as $edge) {
            $mapped = $map($edge);
            if ($mapped === null) {
                continue;
            }

            // Prefix array keys to preserve labels such as the strings "1" and "01".
            $source = "\0" . $mapped->sourceLabel;
            $target = "\0" . $mapped->targetLabel;
            $labels[$source] = $mapped->sourceLabel;
            $labels[$target] = $mapped->targetLabel;

            if ($includeSelfEdges || (!$edge->isSelfEdge() && $source !== $target)) {
                $grouped[$source][$target][] = $edge;
            }
        }

        ksort($grouped, SORT_STRING);
        $edges = [];
        $incoming = [];
        $outgoing = [];
        foreach ($grouped as $source => $byTarget) {
            ksort($byTarget, SORT_STRING);
            foreach ($byTarget as $target => $evidence) {
                $edge = new ProjectedEdge($labels[$source], $labels[$target], $evidence);
                $edges[] = $edge;
                $incoming[$target][] = $edge;
                $outgoing[$source][] = $edge;
            }
        }

        ksort($labels, SORT_STRING);
        $nodes = [];
        foreach ($labels as $key => $label) {
            $nodes[] = new ProjectedNode($label, $incoming[$key] ?? [], $outgoing[$key] ?? []);
        }

        return new ProjectedGraph($nodes, $edges);
    }
}
