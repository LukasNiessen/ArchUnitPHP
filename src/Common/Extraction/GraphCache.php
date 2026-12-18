<?php

declare(strict_types=1);

namespace ArchUnitPHP\Common\Extraction;

/** @internal Cache owned by a project context and shared only by its derived rules. */
final class GraphCache
{
    private ?CachedAnalysis $entry = null;

    public function find(string $key, InstalledPackages $packages, IncludeResolver $includes): ?ProjectAnalysis
    {
        return $this->entry !== null && $this->entry->isFresh($key, $packages, $includes)
            ? $this->entry->analysis
            : null;
    }

    public function remember(CachedAnalysis $entry): void
    {
        $this->entry = $entry;
    }

    public function clear(): void
    {
        $this->entry = null;
    }
}
