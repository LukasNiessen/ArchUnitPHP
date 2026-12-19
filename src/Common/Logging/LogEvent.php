<?php

declare(strict_types=1);

namespace ArchUnitPHP\Common\Logging;

enum LogEvent: string
{
    case CheckStarted = 'check.started';
    case Selection = 'check.selection';
    case EmptySelection = 'check.empty-selection';
    case CheckCompleted = 'check.completed';
    case CheckFailed = 'check.failed';
    case DiscoveryStarted = 'source.discovery.started';
    case DiscoveryCompleted = 'source.discovery.completed';
    case CacheCleared = 'cache.cleared';
    case CacheHit = 'cache.hit';
    case CacheMiss = 'cache.miss';
    case CacheStored = 'cache.stored';
    case ParseStarted = 'extraction.parse.started';
    case ParseFile = 'extraction.parse.file';
    case ParseCompleted = 'extraction.parse.completed';
    case ResolutionStarted = 'extraction.resolution.started';
    case ResolutionCompleted = 'extraction.resolution.completed';
    case Diagnostic = 'extraction.diagnostic';
    case ReferenceIgnored = 'extraction.reference-ignored';
    case ProjectionStarted = 'projection.started';
    case ProjectionCompleted = 'projection.completed';

    public function level(): LogLevel
    {
        return match ($this) {
            self::CheckFailed => LogLevel::Error,
            self::Diagnostic, self::EmptySelection => LogLevel::Warning,
            self::ParseFile => LogLevel::Debug,
            default => LogLevel::Info,
        };
    }
}
