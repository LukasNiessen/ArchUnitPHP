<?php

declare(strict_types=1);

namespace ArchUnitPHP\Common\Extraction;

use ArchUnitPHP\Common\FluentApi\CheckOptions;
use ArchUnitPHP\Common\Logging\CheckLog;
use ArchUnitPHP\Common\Logging\LogEvent;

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
            CheckLog::write($options, LogEvent::CacheCleared);
        }

        $analysis = (new ProjectAnalyzer())->analyze($this->location, $this->options, $this->cache, $options);
        $logger = $options?->logger;
        if ($logger !== null) {
            foreach ($analysis->diagnostics as $diagnostic) {
                CheckLog::write($options, LogEvent::Diagnostic, [
                    'code' => $diagnostic->code->value,
                    'path' => $diagnostic->location->path,
                    'line' => $diagnostic->location->line,
                    'kind' => $diagnostic->kind->value,
                ]);
            }
            foreach ($analysis->factsByFile as $facts) {
                foreach ($facts->suppressed as $reference) {
                    CheckLog::write($options, LogEvent::ReferenceIgnored, [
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
