<?php

declare(strict_types=1);

namespace ArchUnitPHP\Common\Source;

use ArchUnitPHP\Common\Error\AnalysisDiagnostic;
use ArchUnitPHP\Common\Error\SourceError;

/** @internal */
final readonly class ProjectSource
{
    /** @var list<SourcePackage> */
    public array $packages;
    /** @var array<string, SourcePackage> */
    private array $owners;

    /**
     * @param array<string, string> $files Project-relative identifiers mapped to canonical local paths.
     * @param list<SourcePackage> $packages
     * @param list<AnalysisDiagnostic> $discoveryDiagnostics
     * @param array<string, string|null> $ignoreFingerprints
     */
    public function __construct(
        public string $root,
        public ComposerManifest $manifest,
        public array $files,
        array $packages = [],
        public array $discoveryDiagnostics = [],
        public array $ignoreFingerprints = [],
    ) {
        $this->packages = $packages === [] ? [SourcePackage::root($root, $manifest, $files)] : $packages;
        $owners = [];
        foreach ($this->packages as $package) {
            foreach (array_keys($package->files) as $path) {
                if (isset($owners[$path])) {
                    throw new SourceError('A source file belongs to multiple workspace packages.', $path);
                }
                $owners[$path] = $package;
            }
        }
        $this->owners = $owners;
    }

    public function packageForFile(string $path): ?SourcePackage
    {
        return $this->owners[$path] ?? null;
    }

    public function isWorkspace(): bool
    {
        return count($this->packages) > 1;
    }

    public function typeLabel(string $file, string $name): string
    {
        $package = $this->packageForFile($file);

        return $this->isWorkspace() && $package !== null ? $package->name . '::' . $name : $name;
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
