<?php

declare(strict_types=1);

namespace ArchUnitPHP\Common\Source;

use ArchUnitPHP\Common\Error\SourceError;
use ArchUnitPHP\Common\Error\UserError;
use ArchUnitPHP\Common\Matching\Pattern;
use FilesystemIterator;
use UnexpectedValueException;

/** @internal Explicit, root-contained discovery of Composer workspace package directories. */
final class WorkspaceRoots
{
    /**
     * @param list<string> $roots
     * @return list<string>
     */
    public static function discover(string $root, ComposerManifest $manifest, array $roots): array
    {
        $roots = $roots === [] ? self::pathRepositories($manifest) : $roots;
        $selected = [];
        $vendor = ComposerPath::normalize($manifest->vendorDirectory) ?? 'vendor';
        foreach ($roots as $specification) {
            $relative = ComposerPath::normalize($specification)
                ?? throw new UserError('Workspace package roots must be project-relative paths.');
            if ($relative === '') {
                continue;
            }
            if (str_contains($relative, '**')) {
                throw new UserError('Workspace roots use directory-segment wildcards without recursive globstars.');
            }
            $wildcard = str_contains($relative, '*') || str_contains($relative, '?');
            $matches = self::directories($root, $relative, $wildcard);
            foreach ($matches as $candidate) {
                if (
                    $candidate === $vendor || str_starts_with($candidate, $vendor . '/')
                    || $candidate === '.git' || str_starts_with($candidate, '.git/')
                ) {
                    throw new UserError('Vendor and Git directories cannot be selected as workspace packages.');
                }
                $absolute = $root . '/' . $candidate;
                $canonical = realpath($absolute);
                if ($canonical === false || str_replace('\\', '/', $canonical) !== str_replace('\\', '/', $absolute)) {
                    throw new SourceError(
                        'A workspace package crosses a link or has mismatched path spelling.',
                        $candidate,
                    );
                }
                if (is_file($absolute . '/composer.json')) {
                    $selected["\0" . $candidate] = $candidate;
                } elseif (!$wildcard) {
                    throw new SourceError('A workspace package root needs composer.json.', $candidate);
                }
            }
        }
        $paths = array_values($selected);
        sort($paths, SORT_STRING);

        return $paths;
    }

    /**
     * @param list<string>|null $roots
     * @return list<string>|null
     */
    public static function scope(?array $roots, string $package): ?array
    {
        if ($roots === null) {
            return null;
        }
        $scoped = [];
        foreach ($roots as $root) {
            $relative = ComposerPath::normalize($root)
                ?? throw new UserError('Analysis roots must be project-relative paths.');
            if ($package === '') {
                $scoped[] = $relative;
            } elseif ($relative === '' || $package === $relative || str_starts_with($package, $relative . '/')) {
                $scoped[] = '';
            } elseif (str_starts_with($relative, $package . '/')) {
                $scoped[] = substr($relative, strlen($package) + 1);
            }
        }

        return array_values(array_unique($scoped));
    }

    /** @return list<string> */
    private static function pathRepositories(ComposerManifest $manifest): array
    {
        $repositories = $manifest->data['repositories'] ?? [];
        if (!is_array($repositories)) {
            throw new SourceError('Composer repositories must be an array or object.', 'composer.json');
        }
        $paths = [];
        foreach ($repositories as $repository) {
            if (!is_array($repository) || ($repository['type'] ?? null) !== 'path') {
                continue;
            }
            $url = $repository['url'] ?? null;
            if (!is_string($url) || $url === '') {
                throw new SourceError('A Composer path repository needs a local URL.', 'composer.json');
            }
            $paths[] = $url;
        }

        return $paths;
    }

    /** @return list<string> */
    private static function directories(string $root, string $relative, bool $wildcard): array
    {
        $current = [''];
        foreach (explode('/', $relative) as $segment) {
            $next = [];
            foreach ($current as $parent) {
                $prefix = $parent === '' ? '' : $parent . '/';
                if (!str_contains($segment, '*') && !str_contains($segment, '?')) {
                    $candidate = $prefix . $segment;
                    if (is_link($root . '/' . $candidate)) {
                        throw new SourceError('A workspace root crosses a symbolic link.', $candidate);
                    }
                    if (is_dir($root . '/' . $candidate)) {
                        $next[] = $candidate;
                    } elseif (!$wildcard) {
                        throw new SourceError('A workspace package directory does not exist.', $candidate);
                    }
                    continue;
                }
                $pattern = Pattern::glob($segment);
                try {
                    $entries = new FilesystemIterator($root . '/' . $parent, FilesystemIterator::SKIP_DOTS);
                } catch (UnexpectedValueException $error) {
                    throw new SourceError(
                        'Cannot enumerate workspace packages.',
                        $parent === '' ? null : $parent,
                        $error,
                    );
                }
                for ($entries->rewind(); $entries->valid(); $entries->next()) {
                    if ($entries->isDir() && !$entries->isLink() && $pattern->matches($entries->getFilename())) {
                        $next[] = $prefix . $entries->getFilename();
                    }
                }
            }
            $current = $next;
        }

        return $current;
    }
}
