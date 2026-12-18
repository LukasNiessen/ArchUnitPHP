<?php

declare(strict_types=1);

namespace ArchUnitPHP\Common\Extraction;

use ArchUnitPHP\Common\FluentApi\CheckOptions;

/** @internal The source configuration shared by rules derived from one project. */
final readonly class ProjectContext
{
    private GraphCache $cache;

    public function __construct(private ?string $location, private ?AnalysisOptions $options)
    {
        $this->cache = new GraphCache();
    }

    public function analyze(?CheckOptions $options = null): ProjectAnalysis
    {
        if ($options?->clearGraphCache === true) {
            $this->cache->clear();
        }

        return (new ProjectAnalyzer())->analyze($this->location, $this->options, $this->cache);
    }
}
