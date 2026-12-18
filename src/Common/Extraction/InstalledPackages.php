<?php

declare(strict_types=1);

namespace ArchUnitPHP\Common\Extraction;

use ArchUnitPHP\Common\Error\SourceError;
use ArchUnitPHP\Common\Source\AutoloadPaths;
use ArchUnitPHP\Common\Source\ComposerPath;
use ArchUnitPHP\Common\Source\ProjectSource;
use JsonException;

/** @internal */
final class InstalledPackages
{
    /** @var list<InstalledPackage> */
    private array $packages = [];
    private string $metadataHash = '';

    public function __construct(ProjectSource $project, private readonly AstExtractor $extractor)
    {
        $vendorDirectory = ComposerPath::normalize($project->manifest->vendorDirectory);
        if ($vendorDirectory === null || $vendorDirectory === '') {
            return;
        }

        $root = rtrim(str_replace('\\', '/', $project->root), '/');
        $vendor = $root . '/' . $vendorDirectory;
        $metadataPath = $vendor . '/composer/installed.json';
        $resolved = realpath($metadataPath);
        if ($resolved === false || !str_starts_with(str_replace('\\', '/', $resolved), $vendor . '/')) {
            return;
        }

        foreach ($this->metadata($resolved, $vendorDirectory . '/composer/installed.json') as $entry) {
            $name = $entry['name'] ?? null;
            $installPath = $entry['install-path'] ?? null;
            if (
                !is_string($name) || !is_string($installPath)
                || $installPath === '' || str_contains($installPath, "\0")
            ) {
                continue;
            }

            $absolute = realpath($vendor . '/composer/' . $installPath);
            if ($absolute === false) {
                continue;
            }

            $normalized = str_replace('\\', '/', $absolute);
            if (!str_starts_with($normalized, $vendor . '/') || !is_file($absolute . '/composer.json')) {
                continue;
            }

            $this->packages[] = new InstalledPackage(
                $name,
                substr($normalized, strlen($root) + 1),
                $absolute,
                AutoloadPaths::fromManifest($entry['autoload'] ?? [], 'installed package autoload'),
            );
        }
    }

    /** @return list<string> */
    public function owners(SymbolKind $kind, string $name): array
    {
        $owners = [];
        foreach ($this->packages as $package) {
            if ($package->declares($kind, $name, $this->extractor)) {
                $owners[] = $package->name;
            }
        }

        return $this->sorted($owners);
    }

    public function fingerprint(): string
    {
        $directories = array_map(
            static fn (InstalledPackage $package): array => [$package->name, $package->directory],
            $this->packages,
        );

        return hash('sha256', serialize([$this->metadataHash, $directories]));
    }

    public function isFresh(): bool
    {
        foreach ($this->packages as $package) {
            if (!$package->isFresh()) {
                return false;
            }
        }

        return true;
    }

    /** @return list<string> */
    public function fileOwners(string $path): array
    {
        $matches = [];
        foreach ($this->packages as $package) {
            if (str_starts_with($path, $package->directory . '/')) {
                $matches[strlen($package->directory)][] = $package->name;
            }
        }

        return $matches === [] ? [] : $this->sorted($matches[max(array_keys($matches))]);
    }

    /** @return list<array<array-key, mixed>> */
    private function metadata(string $path, string $label): array
    {
        $source = @file_get_contents($path);
        if ($source === false) {
            throw new SourceError('Cannot read installed Composer packages.', $label);
        }
        $this->metadataHash = hash('sha256', $source);

        try {
            $metadata = json_decode($source, true, flags: JSON_THROW_ON_ERROR);
        } catch (JsonException $error) {
            throw new SourceError('Installed Composer package metadata is invalid JSON.', $label, $error);
        }

        $packages = is_array($metadata) ? ($metadata['packages'] ?? null) : null;
        if (!is_array($packages) || !array_is_list($packages)) {
            throw new SourceError('Expected Composer 2 installed package metadata.', $label);
        }

        $entries = [];
        foreach ($packages as $entry) {
            if (!is_array($entry)) {
                throw new SourceError('Invalid entry in installed Composer package metadata.', $label);
            }

            $entries[] = $entry;
        }

        return $entries;
    }

    /**
     * @param list<string> $names
     * @return list<string>
     */
    private function sorted(array $names): array
    {
        $names = array_values(array_unique($names));
        sort($names, SORT_STRING);

        return $names;
    }
}
