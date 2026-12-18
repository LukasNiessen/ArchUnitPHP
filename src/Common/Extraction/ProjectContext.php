<?php

declare(strict_types=1);

namespace ArchUnitPHP\Common\Extraction;

/** @internal The source configuration shared by rules derived from one project. */
final readonly class ProjectContext
{
    public function __construct(private ?string $location, private ?AnalysisOptions $options)
    {
    }

    public function analyze(): ProjectAnalysis
    {
        return (new ProjectAnalyzer())->analyze($this->location, $this->options);
    }
}
