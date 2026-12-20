<?php

declare(strict_types=1);

namespace ArchUnitPHP\Common\Source;

/** @internal The exact source bytes and discovery inputs used for one analysis. */
final readonly class SourceSnapshot
{
    /** @param array<string, string> $contents */
    private function __construct(public array $contents, public string $fingerprint)
    {
    }

    public static function capture(ProjectSource $source): self
    {
        $contents = [];
        $hashes = [];
        foreach ($source->paths() as $path) {
            $contents[$path] = $source->read($path);
            $hashes[$path] = hash('sha256', $contents[$path]);
        }

        return new self($contents, hash('sha256', serialize([
            $source->root,
            $source->manifest->data,
            array_map(static fn (SourcePackage $package): array => [
                $package->name, $package->relativeRoot, $package->manifest->data, array_keys($package->files),
            ], $source->packages),
            $source->files,
            $source->ignoreFingerprints,
            $hashes,
        ])));
    }
}
