<?php

declare(strict_types=1);

namespace ArchUnitPHP\Common\Projection;

use ArchUnitPHP\Common\Extraction\ProjectAnalysis;
use Generator;

/** @internal Projects the named type endpoints retained during file extraction. */
final class SymbolProjector
{
    public static function types(ProjectAnalysis $analysis, bool $includeSelfLoops = false): ProjectedGraph
    {
        return GraphProjector::projectMapped(self::typeMappings($analysis), $includeSelfLoops);
    }

    /** @return Generator<int, array{MappedEdge, Edge}> */
    private static function typeMappings(ProjectAnalysis $analysis): Generator
    {
        foreach ($analysis->factsByFile as $path => $file) {
            foreach ($file->declarations as $declaration) {
                if ($declaration->kind->isType()) {
                    yield [new MappedEdge($declaration->name, $declaration->name), new Edge(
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
                    yield [new MappedEdge($item->sourceType, $item->targetType), new Edge(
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
