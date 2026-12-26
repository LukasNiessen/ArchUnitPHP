<?php

declare(strict_types=1);

namespace ArchUnitPHP\Common\Source;

use ArchUnitPHP\Common\Error\MissingSourceRoot;
use ArchUnitPHP\Common\Error\SourceError;
use ArchUnitPHP\Common\Error\UserError;
use FilesystemIterator;
use UnexpectedValueException;

final class ProjectLocator
{
    /**
     * @param bool $skipMissingAutoloadPaths Skips Composer autoload paths that do not exist instead of
     *     rejecting them, as Composer's autoloader does. Installed packages can declare folders that
     *     their distribution does not ship. Missing explicit source roots are always rejected.
     */
    public function __construct(private readonly bool $skipMissingAutoloadPaths = false)
    {
    }

    /**
     * @param list<string>|null $analysisRoots Explicit project-relative files or directories.
     * @param list<string>|null $workspaceRoots
     */
    public function locate(
        ?string $location = null,
        ?array $analysisRoots = null,
        bool $includeDev = true,
        ?array $workspaceRoots = null,
        bool $honorArchIgnore = true,
    ): ProjectSource {
        if ($analysisRoots === []) {
            throw new UserError('An explicit source scope needs at least one path.');
        }

        $root = $this->root($location);
        $manifest = ComposerManifest::read($root . '/composer.json');
        $ignore = $honorArchIgnore ? ArchIgnore::read($root) : new ArchIgnore();
        if ($workspaceRoots !== null) {
            return $this->workspace($root, $manifest, $analysisRoots, $includeDev, $workspaceRoots, $ignore);
        }

        return new ProjectSource(
            $root,
            $manifest,
            $this->discover($root, $manifest, $analysisRoots, $includeDev, $ignore),
            discoveryDiagnostics: $ignore->diagnostics,
            ignoreFingerprints: $ignore->fingerprints,
        );
    }

    /**
     * @param list<string>|null $analysisRoots
     * @return array<string, string>
     */
    private function discover(
        string $root,
        ComposerManifest $manifest,
        ?array $analysisRoots,
        bool $includeDev,
        ArchIgnore $ignore,
        bool $workspace = false,
        string $packageRoot = '',
    ): array {
        if ($analysisRoots === []) {
            return [];
        }
        $production = $manifest->autoload->roots();
        $roots = $analysisRoots ?? $production;
        $classmap = $analysisRoots === null ? $manifest->autoload->classmap : [];
        if ($analysisRoots === null && $includeDev) {
            $roots = [...$roots, ...$manifest->autoloadDev->roots()];
            $classmap = [...$classmap, ...$manifest->autoloadDev->classmap];
        }
        if ($roots === [] && $manifest->autoloadDev->roots() === []) {
            $roots = [''];
        }

        $excluded = ['vendor', '.git'];
        $vendor = ComposerPath::normalize($manifest->vendorDirectory);
        if ($vendor !== null && $vendor !== '') {
            $excluded[] = $vendor;
        }

        $files = [];
        $visited = [];
        foreach (array_unique($roots) as $path) {
            $relative = ComposerPath::normalize($path);
            if ($relative === null) {
                if ($analysisRoots !== null) {
                    throw new UserError('Analysis roots must be relative to the project without parent segments.');
                }

                throw new SourceError('A Composer source path escapes the project root.', 'composer.json');
            }

            $section = $analysisRoots !== null
                ? 'sourceRoots'
                : (in_array($path, $production, true) ? 'autoload' : 'autoload-dev');
            if (str_contains($relative, '*') && in_array($path, $classmap, true)) {
                $prefix = ComposerPath::literalPrefix($relative);
                if (!$this->verifyRoot($root, $prefix, $workspace, $section, $packageRoot)) {
                    continue;
                }
                $candidates = [];
                $seen = [];
                $this->scan($root, $prefix, $excluded, $candidates, $seen, $workspace, $ignore, $packageRoot);
                $matcher = ComposerPath::treeMatcher($relative);
                foreach ($candidates as $candidate => $absolute) {
                    if ($matcher->matches($candidate)) {
                        $files[$candidate] = $absolute;
                    }
                }

                continue;
            }

            if ($this->verifyRoot($root, $relative, $workspace, $section, $packageRoot)) {
                $this->scan($root, $relative, $excluded, $files, $visited, $workspace, $ignore, $packageRoot);
            }
        }

        ksort($files, SORT_STRING);

        return $files;
    }

    /**
     * @param list<string>|null $analysisRoots
     * @param list<string> $workspaceRoots
     */
    private function workspace(
        string $root,
        ComposerManifest $manifest,
        ?array $analysisRoots,
        bool $includeDev,
        array $workspaceRoots,
        ArchIgnore $rootIgnore,
    ): ProjectSource {
        $selected = WorkspaceRoots::discover($root, $manifest, $workspaceRoots);
        foreach ($analysisRoots ?? [] as $scopeRoot) {
            $normalized = ComposerPath::normalize($scopeRoot)
                ?? throw new UserError('Analysis roots must be relative to the project without parent segments.');
            $this->verifyRoot($root, $normalized, false);
        }
        $packages = [];
        $files = [];
        $names = [];
        $diagnostics = $rootIgnore->diagnostics;
        $fingerprints = $rootIgnore->fingerprints;
        $allRoots = [['', $manifest]];
        foreach ($selected as $relative) {
            try {
                $allRoots[] = [$relative, ComposerManifest::read($root . '/' . $relative . '/composer.json')];
            } catch (SourceError $error) {
                throw new SourceError(
                    'Cannot read nested workspace Composer manifest.',
                    $relative . '/composer.json',
                    $error,
                );
            }
        }
        foreach ($allRoots as [$relative, $packageManifest]) {
            $absolute = $relative === '' ? $root : (realpath($root . '/' . $relative) ?: $root . '/' . $relative);
            $scope = WorkspaceRoots::scope($analysisRoots, $relative);
            $ignore = $rootIgnore;
            if ($relative !== '' && $rootIgnore->fingerprints !== []) {
                $localIgnore = ArchIgnore::read($absolute, $relative);
                $ignore = $rootIgnore->followedBy($localIgnore);
                array_push($diagnostics, ...$localIgnore->diagnostics);
                $fingerprints += $localIgnore->fingerprints;
            }
            $localFiles = $this->discover($absolute, $packageManifest, $scope, $includeDev, $ignore, true, $relative);
            $packageFiles = [];
            foreach ($localFiles as $path => $file) {
                $key = $relative === '' ? $path : $relative . '/' . $path;
                $packageFiles[$key] = $file;
                $files[$key] = $file;
            }
            if ($relative === '') {
                $package = SourcePackage::root($absolute, $packageManifest, $packageFiles);
            } else {
                $name = $packageManifest->data['name'] ?? null;
                if (!is_string($name) || preg_match('~\A[a-z0-9_.-]+/[a-z0-9_.-]+\z~', $name) !== 1) {
                    throw new SourceError(
                        'A nested workspace package needs a valid Composer name.',
                        $relative . '/composer.json',
                    );
                }
                $package = new SourcePackage($name, $relative, $absolute, $packageManifest, $packageFiles);
            }
            $key = strtolower($package->name);
            if (isset($names[$key])) {
                throw new SourceError(
                    'Workspace package names must be distinct.',
                    $relative === '' ? 'composer.json' : $relative . '/composer.json',
                );
            }
            $names[$key] = true;
            $packages[] = $package;
        }
        ksort($files, SORT_STRING);

        return new ProjectSource($root, $manifest, $files, $packages, $diagnostics, $fingerprints);
    }

    private function root(?string $location): string
    {
        if ($location !== null) {
            $candidate = basename($location) === 'composer.json' && is_file($location)
                ? dirname($location)
                : $location;
            $root = $candidate === '' ? false : realpath($candidate);
            if ($root === false || !is_dir($root) || !is_file($root . '/composer.json')) {
                throw new SourceError('The explicit project location must contain a composer.json file.');
            }

            return $root;
        }

        $current = getcwd();
        if ($current !== false) {
            do {
                if (is_file($current . '/composer.json')) {
                    return realpath($current) ?: $current;
                }

                $parent = dirname($current);
                if ($parent === $current) {
                    break;
                }

                $current = $parent;
            } while (true);
        }

        throw new SourceError('No composer.json file was found in the current directory or its parents.');
    }

    /** @param 'autoload'|'autoload-dev'|'sourceRoots' $section */
    private function verifyRoot(
        string $root,
        string $relative,
        bool $workspace,
        string $section = 'sourceRoots',
        string $packageRoot = '',
    ): bool {
        if ($relative === '') {
            return true;
        }

        $candidate = $root;
        foreach (explode('/', $relative) as $segment) {
            $candidate .= '/' . $segment;
            if (is_link($candidate)) {
                throw new SourceError('A configured source path crosses a symbolic link.', $relative);
            }
            if ($workspace && is_dir($candidate) && is_file($candidate . '/composer.json')) {
                return false;
            }
        }

        if (!file_exists($candidate)) {
            if ($this->skipMissingAutoloadPaths && $section !== 'sourceRoots') {
                return false;
            }

            throw new MissingSourceRoot($relative, $section, $packageRoot);
        }

        return true;
    }

    /**
     * @param list<string> $excluded
     * @param array<string, string> $files
     * @param array<string, true> $visited
     */
    private function scan(
        string $root,
        string $relative,
        array $excluded,
        array &$files,
        array &$visited,
        bool $workspace,
        ArchIgnore $ignore,
        string $packageRoot,
    ): void {
        foreach ($excluded as $path) {
            if ($relative === $path || str_starts_with($relative, $path . '/')) {
                return;
            }
        }

        if (isset($visited[$relative])) {
            return;
        }

        $visited[$relative] = true;
        $absolute = $relative === '' ? $root : $root . '/' . $relative;
        $resolved = realpath($absolute);
        if ($resolved === false) {
            throw new SourceError('Cannot resolve a selected source path.', $relative === '' ? null : $relative);
        }

        $canonicalRoot = rtrim(str_replace('\\', '/', $root), '/');
        if ($relative !== '' && !str_starts_with(str_replace('\\', '/', $resolved), $canonicalRoot . '/')) {
            throw new SourceError('A selected source path escapes the project root.', $relative);
        }

        if (is_dir($resolved)) {
            if ($workspace && $relative !== '' && is_file($resolved . '/composer.json')) {
                return;
            }
            try {
                $entries = new FilesystemIterator($resolved, FilesystemIterator::SKIP_DOTS);
            } catch (UnexpectedValueException $error) {
                throw new SourceError(
                    'Cannot enumerate a source directory.',
                    $relative === '' ? null : $relative,
                    $error,
                );
            }

            for ($entries->rewind(); $entries->valid(); $entries->next()) {
                if ($entries->isLink()) {
                    continue;
                }

                $name = $entries->getFilename();
                if (str_contains($name, '\\')) {
                    throw new SourceError('A native source path contains a literal backslash.');
                }

                $this->scan(
                    $root,
                    $relative === '' ? $name : "$relative/$name",
                    $excluded,
                    $files,
                    $visited,
                    $workspace,
                    $ignore,
                    $packageRoot,
                );
            }
        } elseif (
            is_file($resolved) && in_array(strtolower(pathinfo($relative, PATHINFO_EXTENSION)), ['php', 'inc'], true)
        ) {
            $path = $packageRoot === '' ? $relative : $packageRoot . '/' . $relative;
            if (!$ignore->ignores($path)) {
                $files[(new ProjectRelativePath($relative))->value] = $resolved;
            }
        }
    }
}
