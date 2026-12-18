<?php

declare(strict_types=1);

namespace ArchUnitPHP\Slices;

use ArchUnitPHP\Common\Extraction\ProjectAnalysis;
use ArchUnitPHP\Common\Projection\DependencyEvidence;
use ArchUnitPHP\Common\Projection\Edge;
use ArchUnitPHP\Common\Projection\GraphProjector;
use ArchUnitPHP\Common\Projection\ImportKind;
use ArchUnitPHP\Common\Projection\MappedEdge;
use ArchUnitPHP\Common\Projection\NamespaceIndex;
use ArchUnitPHP\Common\Projection\ProjectedGraph;
use ArchUnitPHP\Common\Projection\SymbolProjector;
use ArchUnitPHP\Common\Projection\TargetKind;
use Generator;

/** @internal Projects the shared file or namespace graph into slice labels. */
final class SliceProjector
{
    public static function project(ProjectAnalysis $analysis, SliceMapping $mapping): SliceSnapshot
    {
        if ($mapping->source === SliceSource::NamespaceName) {
            $graph = SymbolProjector::namespaces($analysis);
            $members = (new NamespaceIndex($analysis))->filesByLabel;
        } else {
            $graph = GraphProjector::project(
                $analysis->graph,
                static fn (Edge $edge): ?MappedEdge => $edge->targetKind === TargetKind::InternalFile
                    ? new MappedEdge($edge->source, $edge->target) : null,
            );
            $members = [];
            foreach (array_keys($analysis->factsByFile) as $path) {
                $members[$path] = [$path];
            }
        }

        $mapped = [];
        $filesBySlice = [];
        foreach ($members as $label => $files) {
            $slice = $mapping->label($label);
            if ($slice === null) {
                continue;
            }
            $mapped[$label] = $slice;
            $key = "\0" . $slice;
            foreach ($files as $file) {
                $filesBySlice[$key][$file] = true;
            }
        }
        ksort($filesBySlice, SORT_STRING);
        $slices = [];
        foreach ($filesBySlice as $key => $files) {
            $paths = array_keys($files);
            sort($paths, SORT_STRING);
            $slices[] = new SliceInfo(substr($key, 1), $paths);
        }

        return new SliceSnapshot(
            $slices,
            GraphProjector::projectMapped(self::mappings($graph, $slices, $mapped)),
            $analysis->diagnostics,
        );
    }

    /**
     * @param list<SliceInfo> $slices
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
