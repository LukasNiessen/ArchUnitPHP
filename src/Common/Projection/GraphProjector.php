<?php

declare(strict_types=1);

namespace ArchUnitPHP\Common\Projection;

final class GraphProjector
{
    /** @param list<string> $labels */
    public static function induced(ProjectedGraph $graph, array $labels): ProjectedGraph
    {
        $selected = array_fill_keys($labels, true);
        $within = static fn (ProjectedEdge $edge): bool => isset(
            $selected[$edge->sourceLabel],
            $selected[$edge->targetLabel],
        );
        $nodes = [];
        foreach ($graph->nodes as $node) {
            if (isset($selected[$node->label])) {
                $nodes[] = new ProjectedNode(
                    $node->label,
                    array_values(array_filter($node->incoming, $within)),
                    array_values(array_filter($node->outgoing, $within)),
                );
            }
        }

        return new ProjectedGraph($nodes, array_values(array_filter($graph->edges, $within)));
    }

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
