<?php

declare(strict_types=1);

namespace ArchUnitPHP\Graph;

use ArchUnitPHP\Common\Extraction\ProjectAnalysis;
use ArchUnitPHP\Common\Projection\Edge;
use ArchUnitPHP\Common\Projection\ImportKind;
use ArchUnitPHP\Common\Projection\NamespaceIndex;
use ArchUnitPHP\Common\Projection\TargetKind;

/** @internal Transforms the shared raw graph into inspection and reporting values. */
final class SnapshotProjector
{
    public static function project(ProjectAnalysis $analysis, SnapshotMetadata $metadata): GraphSnapshot
    {
        $namespaces = $metadata->projection === SnapshotProjection::Namespaces ? new NamespaceIndex($analysis) : null;
        $kind = match ($metadata->projection) {
            SnapshotProjection::Files => SnapshotNodeKind::File,
            SnapshotProjection::Folders => SnapshotNodeKind::Folder,
            SnapshotProjection::Namespaces => SnapshotNodeKind::NamespaceNode,
            SnapshotProjection::Packages => SnapshotNodeKind::InternalPackage,
        };

        $members = [];
        if ($metadata->projection === SnapshotProjection::Packages) {
            foreach ($analysis->source->packages as $package) {
                $members[$package->name] = [];
            }
        }
        $idsByFile = [];
        foreach (array_keys($analysis->factsByFile) as $path) {
            $labels = match ($metadata->projection) {
                SnapshotProjection::Files => [$path],
                SnapshotProjection::Folders => [self::folder($path, $metadata->folderDepth)],
                SnapshotProjection::Namespaces => $namespaces?->labelsByFile[$path] ?? [],
                SnapshotProjection::Packages => [$analysis->source->packageForFile($path)->name ?? '<project>'],
            };
            foreach ($labels as $label) {
                $id = $kind->value . ':' . $label;
                $idsByFile[$path][] = $id;
                $members[$label][] = $path;
            }
        }

        $nodes = [];
        foreach ($members as $label => $files) {
            $node = new SnapshotNode($kind, (string) $label, $files);
            $nodes[$node->id] = $node;
        }

        $edges = [];
        foreach ($analysis->graph as $edge) {
            $external = null;
            if ($edge->targetKind !== TargetKind::InternalFile) {
                $target = new SnapshotNode(SnapshotNodeKind::from($edge->targetKind->value), $edge->target);
                $nodes[$target->id] = $target;
                $external = $target->id;
            }
            $sources = $idsByFile[$edge->source] ?? [];
            $targets = $external === null ? ($idsByFile[$edge->target] ?? []) : [$external];
            if ($namespaces === null) {
                foreach ($sources as $sourceId) {
                    foreach ($targets as $targetId) {
                        if ($sourceId !== $targetId) {
                            $edges[] = new SnapshotEdge($sourceId, $targetId, [$edge]);
                        }
                    }
                }
                continue;
            }
            array_push($edges, ...self::namespaceEdges($edge, $namespaces, $sources, $targets, $external, $nodes));
        }

        return new GraphSnapshot(array_values($nodes), $edges, $metadata);
    }

    private static function folder(string $path, ?int $depth): string
    {
        $separator = strrpos($path, '/');
        if ($separator === false) {
            return '.';
        }
        $folder = substr($path, 0, $separator);

        return $depth === null ? $folder : implode('/', array_slice(explode('/', $folder), 0, $depth));
    }

    /**
     * @param list<string> $sources
     * @param list<string> $targets
     * @param array<string, SnapshotNode> $nodes
     * @return list<SnapshotEdge>
     */
    private static function namespaceEdges(
        Edge $edge,
        NamespaceIndex $index,
        array $sources,
        array $targets,
        ?string $external,
        array &$nodes,
    ): array {
        $edges = [];
        $prefix = SnapshotNodeKind::NamespaceNode->value . ':';
        foreach ($edge->evidence as $item) {
            if ($item->kind === ImportKind::Self) {
                continue;
            }
            if ($item->sourceNamespace !== null) {
                $sourceId = $prefix . $index->label($item->sourceNamespace);
            } elseif (count($sources) === 1) {
                $sourceId = $sources[0];
            } else {
                // A reference without namespace attribution retains its known file endpoint.
                $source = new SnapshotNode(SnapshotNodeKind::File, $edge->source, [$edge->source]);
                $nodes[$source->id] = $source;
                $sourceId = $source->id;
            }
            $destinations = $external === null && $item->targetNamespace !== null
                ? [$prefix . $index->label($item->targetNamespace)] : $targets;
            foreach ($destinations as $targetId) {
                if ($sourceId !== $targetId) {
                    $edges[] = new SnapshotEdge($sourceId, $targetId, [new Edge(
                        $edge->source,
                        $edge->target,
                        $edge->targetKind,
                        [$item],
                    )]);
                }
            }
        }

        return $edges;
    }
}
