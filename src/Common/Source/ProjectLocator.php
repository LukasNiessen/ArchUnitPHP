<?php

declare(strict_types=1);

namespace ArchUnitPHP\Common\Source;

use ArchUnitPHP\Common\Error\SourceError;
use ArchUnitPHP\Common\Error\UserError;
use FilesystemIterator;
use UnexpectedValueException;

final class ProjectLocator
{
    /** @param list<string>|null $analysisRoots Explicit project-relative files or directories. */
    public function locate(
        ?string $location = null,
        ?array $analysisRoots = null,
        bool $includeDev = true,
    ): ProjectSource {
        if ($analysisRoots === []) {
            throw new UserError('An explicit source scope needs at least one path.');
        }

        $root = $this->root($location);
        $manifest = ComposerManifest::read($root . '/composer.json');
        $roots = $analysisRoots ?? $manifest->autoload->roots();
        if ($analysisRoots === null && $includeDev) {
            $roots = [...$roots, ...$manifest->autoloadDev->roots()];
        }
        if ($roots === [] && $manifest->autoloadDev->roots() === []) {
            $roots = [''];
        }

        $excluded = ['vendor', '.git'];
        $vendor = $this->relativeRoot($manifest->vendorDirectory);
        if ($vendor !== null && $vendor !== '') {
            $excluded[] = $vendor;
        }

        $files = [];
        $visited = [];
        foreach ($roots as $path) {
            $relative = $this->relativeRoot($path);
            if ($relative === null) {
                if ($analysisRoots !== null) {
                    throw new UserError('Analysis roots must be relative to the project without parent segments.');
                }

                throw new SourceError('A Composer source path escapes the project root.', 'composer.json');
            }

            $this->verifyRoot($root, $relative);
            $this->scan($root, $relative, $excluded, $files, $visited);
        }

        ksort($files, SORT_STRING);

        return new ProjectSource($root, $manifest, $files);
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

    private function relativeRoot(string $value): ?string
    {
        $path = str_replace('\\', '/', $value);
        if (
            str_starts_with($path, '/') || preg_match('/\A[A-Za-z]:/', $path) === 1
            || str_contains($path, "\0") || preg_match('//u', $path) !== 1
        ) {
            return null;
        }

        $segments = explode('/', $path);
        if (in_array('..', $segments, true)) {
            return null;
        }

        return implode('/', array_filter(
            $segments,
            static fn (string $segment): bool => $segment !== '' && $segment !== '.',
        ));
    }

    private function verifyRoot(string $root, string $relative): void
    {
        if ($relative === '') {
            return;
        }

        $candidate = $root;
        foreach (explode('/', $relative) as $segment) {
            $candidate .= '/' . $segment;
            if (is_link($candidate)) {
                throw new SourceError('A configured source path crosses a symbolic link.', $relative);
            }
        }

        if (!file_exists($candidate)) {
            throw new SourceError('A configured source path does not exist.', $relative);
        }
    }

    /**
     * @param list<string> $excluded
     * @param array<string, string> $files
     * @param array<string, true> $visited
     */
    private function scan(string $root, string $relative, array $excluded, array &$files, array &$visited): void
    {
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

                $this->scan($root, $relative === '' ? $name : "$relative/$name", $excluded, $files, $visited);
            }
        } elseif (is_file($resolved) && strtolower(pathinfo($relative, PATHINFO_EXTENSION)) === 'php') {
            $files[(new ProjectRelativePath($relative))->value] = $resolved;
        }
    }
}
