<?php

declare(strict_types=1);

namespace ArchUnitPHP\Common\Extraction;

use ArchUnitPHP\Common\Error\IncompleteAnalysis;
use ArchUnitPHP\Common\FluentApi\ExtractionStrictness;

/** @internal */
final class DependencyCompleteness
{
    /** @param list<string> $files */
    public static function requireKnown(
        ProjectAnalysis $analysis,
        array $files,
        ExtractionStrictness $strictness,
        bool $hasViolations,
    ): void {
        if ($strictness === ExtractionStrictness::Permissive) {
            return;
        }
        if ($strictness === ExtractionStrictness::Diagnostic && $hasViolations) {
            return;
        }

        $selected = array_fill_keys($files, true);
        $diagnostics = [];
        foreach ($analysis->diagnostics as $diagnostic) {
            if (isset($selected[$diagnostic->location->path])) {
                $diagnostics[] = $diagnostic;
            }
        }

        if ($diagnostics !== []) {
            throw new IncompleteAnalysis($diagnostics);
        }
    }
}
