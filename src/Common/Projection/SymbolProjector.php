<?php

declare(strict_types=1);

namespace ArchUnitPHP\Common\Projection;

use ArchUnitPHP\Common\Extraction\ProjectAnalysis;
use Generator;

/** @internal Projects semantic endpoints retained during file extraction. */
final class SymbolProjector
{
    public static function types(ProjectAnalysis $analysis, bool $includeSelfLoops = false): ProjectedGraph
    {
        return GraphProjector::projectMapped(self::typeMappings($analysis), $includeSelfLoops);
    }

    public static function namespaces(ProjectAnalysis $analysis, bool $includeSelfLoops = false): ProjectedGraph
    {
        return GraphProjector::projectMapped(self::namespaceMappings($analysis), $includeSelfLoops);
    }

    /** @return Generator<int, array{MappedEdge, Edge}> */
    private static function namespaceMappings(ProjectAnalysis $analysis): Generator
    {
        $index = new NamespaceIndex($analysis);
        foreach ($index->labelsByFile as $path => $labels) {
            foreach ($labels as $label) {
                yield [new MappedEdge($label, $label), new Edge(
                    $path,
                    $path,
                    TargetKind::InternalFile,
                    [new DependencyEvidence(ImportKind::Self)],
                )];
            }
        }

        foreach ($analysis->graph as $edge) {
            if ($edge->targetKind !== TargetKind::InternalFile) {
                continue;
            }
            foreach ($edge->evidence as $item) {
                if ($item->sourceNamespace === null) {
                    continue;
                }
                $source = $index->label($item->sourceNamespace);
                // Includes address an entire file, while symbol references address a single namespace.
                $targets = $item->targetNamespace === null ? ($index->labelsByFile[$edge->target] ?? [])
                    : [$index->label($item->targetNamespace)];
                foreach ($targets as $target) {
                    yield [new MappedEdge($source, $target), new Edge(
                        $edge->source,
                        $edge->target,
                        $edge->targetKind,
                        [$item],
                    )];
                }
            }
        }
    }

    /** @return Generator<int, array{MappedEdge, Edge}> */
    private static function typeMappings(ProjectAnalysis $analysis): Generator
    {
        foreach ($analysis->factsByFile as $path => $file) {
            foreach ($file->declarations as $declaration) {
                if ($declaration->kind->isType()) {
                    $label = $analysis->source->typeLabel($path, $declaration->name);
                    yield [new MappedEdge($label, $label), new Edge(
                        $path,
                        $path,
                        TargetKind::InternalFile,
                        [new DependencyEvidence(ImportKind::Self)],
                    )];
                }
            }
        }

        foreach ($analysis->graph as $edge) {
            if ($edge->targetKind !== TargetKind::InternalFile) {
                continue;
            }
            foreach ($edge->evidence as $item) {
                if ($item->sourceType !== null && $item->targetType !== null) {
                    $source = $analysis->source->typeLabel($edge->source, $item->sourceType);
                    $target = $analysis->source->typeLabel($edge->target, $item->targetType);
                    yield [new MappedEdge($source, $target), new Edge(
                        $edge->source,
                        $edge->target,
                        $edge->targetKind,
                        [$item],
                    )];
                }
            }
        }
    }
}
