<?php

declare(strict_types=1);

namespace ArchUnitPHP\Common\Source;

use ArchUnitPHP\Common\Error\SourceError;

/** @internal */
final readonly class ProjectSource
{
    /** @param array<string, string> $files Project-relative identifiers mapped to canonical local paths. */
    public function __construct(public string $root, public ComposerManifest $manifest, public array $files)
    {
    }

    /** @return list<string> */
    public function paths(): array
    {
        return array_keys($this->files);
    }

    public function read(string $path): string
    {
        $absolute = $this->files[$path] ?? null;
        if ($absolute === null) {
            throw new SourceError('Source file was not part of project discovery.', $path);
        }

        clearstatcache(true, $absolute);
        if (realpath($absolute) !== $absolute || is_link($absolute)) {
            throw new SourceError('The source file changed after discovery.', $path);
        }

        $source = @file_get_contents($absolute);
        if ($source === false) {
            throw new SourceError('Cannot read PHP source.', $path);
        }

        return $source;
    }
}
