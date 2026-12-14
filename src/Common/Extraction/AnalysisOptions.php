<?php

declare(strict_types=1);

namespace ArchUnitPHP\Common\Extraction;

final readonly class AnalysisOptions
{
    /**
     * @param list<string>|null $sourceRoots
     * @param list<string>|null $includePath
     */
    public function __construct(
        public ?array $sourceRoots = null,
        public bool $includeDev = true,
        public ?string $workingDirectory = null,
        public ?array $includePath = null,
    ) {
    }
}
