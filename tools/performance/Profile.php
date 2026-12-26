<?php

declare(strict_types=1);

namespace ArchUnitPHP\Tools\Performance;

use ArchUnitPHP\Common\FluentApi\Checkable;
use ArchUnitPHP\Common\FluentApi\CheckOptions;
use ArchUnitPHP\Common\Logging\CheckLogger;
use ArchUnitPHP\Common\Logging\LogEvent;
use ArchUnitPHP\Common\Logging\LogLevel;
use RuntimeException;

final class Profile implements CheckLogger
{
    private int $parsed = 0;
    private int $hits = 0;
    private int $misses = 0;
    private int $edges = 0;
    private int $files = 0;
    private int $projectedEdges = 0;
    /** @var array<string, int|float> */
    private array $timestamps = [];

    public function log(string $event, array $context = []): void
    {
        if ($event === LogEvent::ParseFile->value) {
            $this->parsed++;
            return;
        }
        $this->timestamps[$event] = hrtime(true);
        if ($event === LogEvent::CacheHit->value) {
            $this->hits++;
        } elseif ($event === LogEvent::CacheMiss->value) {
            $this->misses++;
        }
        if ($event === LogEvent::DiscoveryCompleted->value && is_int($context['files'] ?? null)) {
            $this->files = $context['files'];
        }
        if (is_int($context['edges'] ?? null)) {
            if ($event === LogEvent::ProjectionCompleted->value) {
                $this->projectedEdges = $context['edges'];
            } elseif ($event === LogEvent::ResolutionCompleted->value || $event === LogEvent::CacheHit->value) {
                $this->edges = $context['edges'];
            }
        }
    }

    /**
     * A cold measurement rebuilds the analysis, which project contexts would otherwise share.
     *
     * @return array<string, int|float>
     */
    public static function measure(Checkable $rule, bool $cold = false): array
    {
        $logger = new self();
        $options = new CheckOptions(logger: $logger, minimumLogLevel: LogLevel::Debug, clearGraphCache: $cold);
        gc_collect_cycles();
        memory_reset_peak_usage();
        $start = hrtime(true);
        $violations = $rule->check($options);
        $elapsed = hrtime(true) - $start;
        $peak = memory_get_peak_usage();
        if ($violations !== []) {
            throw new RuntimeException('The generated project violated the benchmark rule.');
        }

        return [
            'wallMs' => round($elapsed / 1e6, 3),
            'peakBytes' => $peak,
            'files' => $logger->files,
            'parsedFiles' => $logger->parsed,
            'edges' => $logger->edges,
            'projectedEdges' => $logger->projectedEdges,
            'cacheHits' => $logger->hits,
            'cacheMisses' => $logger->misses,
            'discoveryMs' => $logger->duration(LogEvent::DiscoveryStarted, LogEvent::DiscoveryCompleted),
            'parseMs' => $logger->duration(LogEvent::ParseStarted, LogEvent::ParseCompleted),
            'resolutionMs' => $logger->duration(LogEvent::ResolutionStarted, LogEvent::ResolutionCompleted),
            'projectionMs' => $logger->duration(LogEvent::ProjectionStarted, LogEvent::ProjectionCompleted),
        ];
    }

    private function duration(LogEvent $start, LogEvent $end): float
    {
        $from = $this->timestamps[$start->value] ?? null;
        $to = $this->timestamps[$end->value] ?? null;

        return $from === null || $to === null ? 0.0 : round(($to - $from) / 1e6, 3);
    }
}
