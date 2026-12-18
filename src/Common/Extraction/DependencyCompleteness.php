<?php

declare(strict_types=1);

namespace ArchUnitPHP\Common\Extraction;

use ArchUnitPHP\Common\Error\SourceError;
use ArchUnitPHP\Common\FluentApi\ExtractionStrictness;
use ArchUnitPHP\Common\Projection\Graph;
use ArchUnitPHP\Common\Projection\TargetKind;

/** @internal */
final class DependencyCompleteness
{
    /** @param list<string> $files */
    public static function requireKnown(Graph $graph, array $files, ExtractionStrictness $strictness): void
    {
        if ($strictness === ExtractionStrictness::Permissive) {
            return;
        }

        $selected = array_fill_keys($files, true);
        foreach ($graph->edges as $edge) {
            if ($edge->targetKind === TargetKind::Unresolved && isset($selected[$edge->source])) {
                throw new SourceError(
                    'Unresolved dependency evidence prevents a trustworthy architecture check.',
                    $edge->source,
                    sourceLine: $edge->evidence[0]->line ?? null,
                );
            }
        }
    }
}
