<?php

declare(strict_types=1);

namespace ArchUnitPHP\Common\FluentApi;

use ArchUnitPHP\Common\Logging\CheckLogger;
use ArchUnitPHP\Common\Logging\LogLevel;
use ArchUnitPHP\Common\Error\UserError;

final readonly class CheckOptions
{
    public function __construct(
        public bool $allowEmptyTests = false,
        public ?CheckLogger $logger = null,
        public bool $clearGraphCache = false,
        public ExtractionStrictness $strictness = ExtractionStrictness::Strict,
        public LogLevel $minimumLogLevel = LogLevel::Info,
        public ?string $correlationId = null,
    ) {
        if (
            $correlationId !== null
            && ($correlationId === '' || preg_match('/[\p{Cc}\p{Cf}]/u', $correlationId) !== 0)
        ) {
            throw new UserError('A log correlation ID must be non-empty UTF-8 text without control characters.');
        }
    }
}
