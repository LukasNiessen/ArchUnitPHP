<?php

declare(strict_types=1);

namespace ArchUnitPHP\Common\Projection;

use ArchUnitPHP\Common\Extraction\ProjectAnalysis;
use Generator;

/** @internal Projects shared source nodes into named groups. */
final class GroupingProjector
{
    public static function project(ProjectAnalysis $analysis, NodeGrouping $mapping): GroupedGraph
    {
        if ($mapping->sourceKind() === GroupingSource::NamespaceName) {
            $graph = SymbolProjector::namespaces($analysis);
            $members = (new NamespaceIndex($analysis))->filesByLabel;
        } else {
            $graph = GraphProjector::project($analysis->graph, GraphMappers::perInternalEdge());
            $members = [];
            foreach (array_keys($analysis->factsByFile) as $path) {
                $members[$path] = [$path];
            }
        }

        $mapped = [];
        $filesBySlice = [];
        $labelsBySlice = [];
        foreach ($members as $label => $files) {
            $slice = $mapping->label($label);
            if ($slice === null) {
                continue;
            }
            $mapped[$label] = $slice;
            $key = "\0" . $slice;
            $labelsBySlice[$key][] = $label;
            foreach ($files as $file) {
                $filesBySlice[$key][$file] = true;
            }
        }
        ksort($filesBySlice, SORT_STRING);
        $slices = [];
        foreach ($filesBySlice as $key => $files) {
            $paths = array_keys($files);
            sort($paths, SORT_STRING);
            $labels = $labelsBySlice[$key];
            sort($labels, SORT_STRING);
            $slices[] = new NodeGroup(substr($key, 1), $paths, $labels);
        }

        return new GroupedGraph(
            $slices,
            GraphProjector::projectMapped(self::mappings($graph, $slices, $mapped)),
        );
    }

    /**
     * @param list<NodeGroup> $slices
     * @param array<string, string> $mapped
     * @return Generator<int, array{MappedEdge, Edge}>
     */
    private static function mappings(ProjectedGraph $graph, array $slices, array $mapped): Generator
    {
        foreach ($slices as $slice) {
            foreach ($slice->files as $file) {
                yield [new MappedEdge($slice->name, $slice->name), new Edge(
                    $file,
                    $file,
                    TargetKind::InternalFile,
                    [new DependencyEvidence(ImportKind::Self)],
                )];
            }
        }
        foreach ($graph->edges as $edge) {
            $source = $mapped[$edge->sourceLabel] ?? null;
            $target = $mapped[$edge->targetLabel] ?? null;
            if ($source === null || $target === null || $source === $target) {
                continue;
            }
            foreach ($edge->cumulatedEdges as $original) {
                yield [new MappedEdge($source, $target), $original];
            }
        }
    }
}
