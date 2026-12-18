<?php

declare(strict_types=1);

namespace ArchUnitPHP\Layers;

use ArchUnitPHP\Common\Extraction\ProjectAnalysis;
use ArchUnitPHP\Common\Projection\DependencyEvidence;
use ArchUnitPHP\Common\Projection\Edge;
use ArchUnitPHP\Common\Projection\GraphProjector;
use ArchUnitPHP\Common\Projection\ImportKind;
use ArchUnitPHP\Common\Projection\MappedEdge;
use ArchUnitPHP\Common\Projection\ProjectedGraph;
use ArchUnitPHP\Common\Projection\TargetKind;
use Generator;

/** @internal Maps original dependency evidence onto named layer endpoints. */
final class LayerProjector
{
    public static function project(ProjectAnalysis $analysis, LayerMembership $membership): ProjectedGraph
    {
        return GraphProjector::projectMapped(self::mappings($analysis, $membership));
    }

    /** @return Generator<int, array{MappedEdge, Edge}> */
    private static function mappings(ProjectAnalysis $analysis, LayerMembership $membership): Generator
    {
        foreach ($analysis->graph as $edge) {
            if ($edge->targetKind !== TargetKind::InternalFile) {
                continue;
            }
            if ($edge->isSelfEdge()) {
                foreach ($membership->layers($edge->source) as $layer) {
                    yield [new MappedEdge($layer, $layer), new Edge(
                        $edge->source,
                        $edge->target,
                        $edge->targetKind,
                        [new DependencyEvidence(ImportKind::Self)],
                    )];
                }
            }
            foreach ($edge->evidence as $item) {
                if ($item->sourceNamespace === null) {
                    continue;
                }
                $source = $membership->layerOf($edge->source, $item->sourceNamespace, $item->sourceType);
                if ($source === null) {
                    continue;
                }
                if ($item->targetNamespace === null) {
                    $targets = $membership->layers($edge->target);
                } else {
                    $target = $membership->layerOf($edge->target, $item->targetNamespace, $item->targetType);
                    $targets = $target === null ? [] : [$target];
                }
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
}
