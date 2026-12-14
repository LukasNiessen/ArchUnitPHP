<?php

declare(strict_types=1);

namespace ArchUnitPHP\Common\FluentApi;

use ArchUnitPHP\Common\Logging\CheckLogger;

final readonly class CheckOptions
{
    public function __construct(
        public bool $allowEmptyTests = false,
        public ?CheckLogger $logger = null,
        public bool $clearGraphCache = false,
        public ExtractionStrictness $strictness = ExtractionStrictness::Strict,
    ) {
    }
}
