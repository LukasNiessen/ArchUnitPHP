<?php

declare(strict_types=1);

namespace ArchUnitPHP\Slices;

use ArchUnitPHP\Common\Error\AnalysisDiagnostic;
use ArchUnitPHP\Common\Projection\ProjectedGraph;

final readonly class SliceSnapshot
{
    /**
     * @param list<SliceInfo> $slices
     * @param list<AnalysisDiagnostic> $diagnostics
     */
    public function __construct(
        public array $slices,
        public ProjectedGraph $graph,
        public array $diagnostics = [],
    ) {
    }
}
