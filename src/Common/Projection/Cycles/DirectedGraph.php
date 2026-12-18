<?php

declare(strict_types=1);

namespace ArchUnitPHP\Common\Projection\Cycles;

use ArchUnitPHP\Common\Error\UserError;
use ArchUnitPHP\Common\Projection\ImportKind;
use ArchUnitPHP\Common\Projection\ProjectedEdge;
use ArchUnitPHP\Common\Projection\ProjectedGraph;
use ArchUnitPHP\Common\Projection\ProjectedNode;

/** @internal Sorted numeric adjacency for the graph algorithms. */
final readonly class DirectedGraph
{
    /**
     * @param list<string> $labels
     * @param list<list<int>> $adjacency
     */
    private function __construct(public array $labels, public array $adjacency)
    {
    }

    public static function fromProjection(ProjectedGraph $graph, bool $includeSelfLoops): self
    {
        $labels = array_map(static fn (ProjectedNode $node): string => $node->label, $graph->nodes);
        $labels = array_values(array_unique($labels));
        sort($labels, SORT_STRING);
        $indexes = [];
        foreach ($labels as $index => $label) {
            $indexes["\0" . $label] = $index;
        }

        $targets = array_fill(0, count($labels), []);
        foreach ($graph->edges as $edge) {
            $source = $indexes["\0" . $edge->sourceLabel] ?? null;
            $target = $indexes["\0" . $edge->targetLabel] ?? null;
            if ($source === null || $target === null) {
                throw new UserError('Every projected dependency must have both endpoint nodes.');
            }
            if ($source === $target && (!$includeSelfLoops || !self::hasRealEvidence($edge))) {
                continue;
            }
            $targets[$source][$target] = true;
        }

        $adjacency = [];
        foreach ($targets as $targetSet) {
            $neighbors = array_keys($targetSet);
            sort($neighbors, SORT_NUMERIC);
            $adjacency[] = $neighbors;
        }

        return new self($labels, $adjacency);
    }

    private static function hasRealEvidence(ProjectedEdge $edge): bool
    {
        foreach ($edge->cumulatedEdges as $original) {
            foreach ($original->importKinds as $kind) {
                if ($kind !== ImportKind::Self) {
                    return true;
                }
            }
        }

        return false;
    }
}
