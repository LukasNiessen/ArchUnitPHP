<?php

declare(strict_types=1);

namespace ArchUnitPHP\Slices;

use ArchUnitPHP\Common\Error\AnalysisDiagnostic;
use ArchUnitPHP\Common\Error\TechnicalError;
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

    public function renderPlantUml(): string
    {
        return PlantUmlDiagram::fromSnapshot($this)->render();
    }

    public function exportPlantUml(string $path): void
    {
        $contents = $this->renderPlantUml();
        if (@file_put_contents($path, $contents, LOCK_EX) !== strlen($contents)) {
            throw new TechnicalError('Cannot write the PlantUML diagram to ' . $path . '.');
        }
    }
}
