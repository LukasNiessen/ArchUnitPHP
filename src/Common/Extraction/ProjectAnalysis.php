<?php

declare(strict_types=1);

namespace ArchUnitPHP\Common\Extraction;

use ArchUnitPHP\Common\Error\AnalysisDiagnostic;
use ArchUnitPHP\Common\Projection\Graph;
use ArchUnitPHP\Common\Source\ProjectSource;

/** @internal */
final readonly class ProjectAnalysis
{
    /**
     * @param array<string, FileFacts> $factsByFile
     * @param array<string, string> $sourceContents
     * @param list<AnalysisDiagnostic> $diagnostics
     */
    public function __construct(
        public ProjectSource $source,
        public array $factsByFile,
        public Graph $graph,
        public array $sourceContents,
        public array $diagnostics = [],
    ) {
    }
}
