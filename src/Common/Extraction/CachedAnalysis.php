<?php

declare(strict_types=1);

namespace ArchUnitPHP\Common\Extraction;

/** @internal */
final readonly class CachedAnalysis
{
    /** @param list<IncludeResolution> $includeResults */
    public function __construct(
        public ProjectAnalysis $analysis,
        private string $key,
        private InstalledPackages $packages,
        private array $includeResults,
    ) {
    }

    public function isFresh(string $key, InstalledPackages $packages, IncludeResolver $includes): bool
    {
        if ($key !== $this->key || $packages->fingerprint() !== $this->packages->fingerprint()) {
            return false;
        }

        if (!$this->packages->isFresh()) {
            return false;
        }

        foreach ($this->includeResults as $previous) {
            $current = $includes->resolve($previous->reference);
            if ($current->status !== $previous->status || $current->target !== $previous->target) {
                return false;
            }
        }

        return true;
    }
}
