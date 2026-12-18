<?php

declare(strict_types=1);

namespace ArchUnitPHP\Common\Error;

final class IncompleteAnalysis extends SourceError
{
    /** @param non-empty-list<AnalysisDiagnostic> $diagnostics */
    public function __construct(public readonly array $diagnostics)
    {
        $first = $diagnostics[0];
        parent::__construct(
            'Unresolved dependency evidence prevents a trustworthy architecture check (' . $first->code->value . ').',
            $first->location->path,
            sourceLine: $first->location->line,
        );
    }
}
