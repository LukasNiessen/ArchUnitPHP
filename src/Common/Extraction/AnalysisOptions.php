<?php

declare(strict_types=1);

namespace ArchUnitPHP\Common\Extraction;

final readonly class AnalysisOptions
{
    /**
     * @param list<string>|null $sourceRoots
     * @param list<string>|null $includePath
     * @param list<string>|null $workspaceRoots Explicit package roots, or an empty list for root path repositories.
     */
    public function __construct(
        public ?array $sourceRoots = null,
        public bool $includeDev = true,
        public ?string $workingDirectory = null,
        public ?array $includePath = null,
        public ?array $workspaceRoots = null,
    ) {
    }
}
