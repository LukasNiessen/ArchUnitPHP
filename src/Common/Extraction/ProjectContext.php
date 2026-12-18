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

        $analysis = (new ProjectAnalyzer())->analyze($this->location, $this->options, $this->cache);
        $logger = $options?->logger;
        if ($logger !== null) {
            foreach ($analysis->diagnostics as $diagnostic) {
                $logger->log('extraction.diagnostic', [
                    'code' => $diagnostic->code->value,
                    'path' => $diagnostic->location->path,
                    'line' => $diagnostic->location->line,
                    'kind' => $diagnostic->kind->value,
                ]);
            }
            foreach ($analysis->factsByFile as $facts) {
                foreach ($facts->suppressed as $reference) {
                    $logger->log('extraction.reference-ignored', [
                        'path' => $reference->location->path,
                        'line' => $reference->location->line,
                        'kind' => $reference->kind->value,
                    ]);
                }
            }
        }

        return $analysis;
    }
}
