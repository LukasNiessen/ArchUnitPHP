<?php

declare(strict_types=1);

namespace ArchUnitPHP\Common\Extraction;

/**
 * @internal The analysis cache of one project context.
 *
 * A context reuses its own latest analysis first. Otherwise it reuses an analysis that another context
 * in this PHP process stored under the same key. The key covers the project root, the source bytes and
 * discovered paths, Composer manifests, ignore files, the analysis options and the checking runtime.
 * Every reuse still verifies installed packages and include lookups. The process keeps only the most
 * recently used analyses, so retained memory stays bounded however many entry points a suite creates.
 */
final class GraphCache
{
    /** The number of analyses that other project contexts in this process can reuse. */
    public const SHARED_ENTRIES = 2;

    /** @var array<string, CachedAnalysis> Least recently used first. */
    private static array $shared = [];

    private ?CachedAnalysis $entry = null;
    private bool $refresh = false;

    public function find(string $key, InstalledPackages $packages, IncludeResolver $includes): ?ProjectAnalysis
    {
        if ($this->refresh) {
            // Release the analysis that the rebuild replaces before building it, as the context's own was.
            unset(self::$shared[$key]);

            return null;
        }

        foreach ([$this->entry, self::$shared[$key] ?? null] as $candidate) {
            if ($candidate !== null && $candidate->isFresh($key, $packages, $includes)) {
                $this->entry = $candidate;
                self::share($candidate);

                return $candidate->analysis;
            }
        }

        return null;
    }

    public function remember(CachedAnalysis $entry): void
    {
        $this->entry = $entry;
        $this->refresh = false;
        self::share($entry);
    }

    /** Forgets this context's analysis and rebuilds the next one instead of reusing a shared analysis. */
    public function clear(): void
    {
        $this->entry = null;
        $this->refresh = true;
    }

    /** Releases every analysis shared between project contexts, for example between isolated tests. */
    public static function clearShared(): void
    {
        self::$shared = [];
    }

    private static function share(CachedAnalysis $entry): void
    {
        unset(self::$shared[$entry->key]);
        self::$shared[$entry->key] = $entry;
        while (count(self::$shared) > self::SHARED_ENTRIES) {
            unset(self::$shared[array_key_first(self::$shared)]);
        }
    }
}
