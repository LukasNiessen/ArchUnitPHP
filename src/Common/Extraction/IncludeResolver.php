<?php

declare(strict_types=1);

namespace ArchUnitPHP\Common\Extraction;

use ArchUnitPHP\Common\Error\UserError;
use ArchUnitPHP\Common\Source\ComposerPath;
use ArchUnitPHP\Common\Source\ProjectSource;

/** @internal */
final readonly class IncludeResolver
{
    private string $root;
    private ?string $workingDirectory;

    /** @var list<string>|null */
    private ?array $includePath;

    /** @param list<string>|null $includePath Ordered, project-relative runtime include directories. */
    public function __construct(
        private ProjectSource $project,
        ?string $workingDirectory = null,
        ?array $includePath = null,
    ) {
        $this->root = rtrim(str_replace('\\', '/', $project->root), '/');
        $this->workingDirectory = $workingDirectory === null ? null : $this->directory($workingDirectory);
        $this->includePath = $includePath === null ? null : array_map($this->directory(...), $includePath);
    }

    public function resolve(IncludeReference $reference): IncludeResolution
    {
        $operand = $reference->path;
        if ($operand === null) {
            return new IncludeResolution($reference, IncludeStatus::Dynamic);
        }

        if (
            (!$operand->projectAnchored && $operand->value === '')
            || str_contains($operand->value, "\0") || preg_match('//u', $operand->value) !== 1
        ) {
            return new IncludeResolution($reference, IncludeStatus::InvalidPath);
        }

        if (!$operand->projectAnchored && preg_match('~\A[a-zA-Z][a-zA-Z0-9+.-]+://~', $operand->value) === 1) {
            return new IncludeResolution($reference, IncludeStatus::Resource, $operand->value);
        }

        if (DIRECTORY_SEPARATOR === '/' && str_contains($operand->value, '\\')) {
            return new IncludeResolution($reference, IncludeStatus::InvalidPath);
        }

        $path = str_replace('\\', '/', $operand->value);
        if ($operand->projectAnchored) {
            if ($path === '') {
                return new IncludeResolution($reference, IncludeStatus::Missing);
            }

            return str_starts_with($path, '/')
                ? $this->candidate($reference, ltrim($path, '/'))
                : new IncludeResolution($reference, IncludeStatus::OutsideProject);
        }

        if (str_starts_with($path, '/') || preg_match('/\A[A-Za-z]:/', $path) === 1) {
            return str_starts_with($path, $this->root . '/')
                ? $this->candidate($reference, substr($path, strlen($this->root) + 1))
                : new IncludeResolution($reference, IncludeStatus::OutsideProject);
        }

        if ($this->workingDirectory === null) {
            return new IncludeResolution($reference, IncludeStatus::ContextDependent);
        }

        if (str_starts_with($path, './') || str_starts_with($path, '../')) {
            return $this->candidate($reference, $this->workingDirectory . '/' . $path);
        }

        if ($this->includePath === null) {
            return new IncludeResolution($reference, IncludeStatus::ContextDependent);
        }

        $sourceDirectory = str_contains($reference->location->path, '/') ? dirname($reference->location->path) : '';
        $result = new IncludeResolution($reference, IncludeStatus::Missing);
        foreach (array_unique([...$this->includePath, $sourceDirectory, $this->workingDirectory]) as $directory) {
            $result = $this->candidate($reference, $directory . '/' . $path);
            if ($result->status !== IncludeStatus::Missing) {
                return $result;
            }
        }

        return $result;
    }

    private function candidate(IncludeReference $reference, string $path): IncludeResolution
    {
        $segments = [];
        foreach (explode('/', $path) as $segment) {
            if ($segment === '..') {
                if ($segments === []) {
                    return new IncludeResolution($reference, IncludeStatus::OutsideProject);
                }

                $directory = $this->root . '/' . implode('/', $segments);
                $physicalDirectory = realpath($directory);
                if ($physicalDirectory === false || !is_dir($physicalDirectory)) {
                    return new IncludeResolution($reference, IncludeStatus::Missing);
                }

                $physicalPath = str_replace('\\', '/', $physicalDirectory);
                if (!str_starts_with($physicalPath, $this->root . '/')) {
                    return new IncludeResolution($reference, IncludeStatus::OutsideProject);
                }

                if ($physicalPath !== $directory) {
                    return new IncludeResolution($reference, IncludeStatus::NotAnalyzed);
                }

                array_pop($segments);
            } elseif ($segment !== '' && $segment !== '.') {
                $segments[] = $segment;
            }
        }

        $relative = implode('/', $segments);
        if ($relative === '') {
            return new IncludeResolution($reference, IncludeStatus::Missing);
        }

        $candidate = $this->root . '/' . $relative;
        clearstatcache(true, $candidate);
        $resolved = realpath($candidate);
        if ($resolved === false) {
            return new IncludeResolution($reference, IncludeStatus::Missing, $relative);
        }

        if (!str_starts_with(str_replace('\\', '/', $resolved), $this->root . '/')) {
            return new IncludeResolution($reference, IncludeStatus::OutsideProject);
        }

        if (!is_file($resolved)) {
            return new IncludeResolution($reference, IncludeStatus::Missing, $relative);
        }

        $known = ($this->project->files[$relative] ?? null) === $resolved && !is_link($candidate);

        $status = $known ? IncludeStatus::Resolved : IncludeStatus::NotAnalyzed;

        return new IncludeResolution($reference, $status, $relative);
    }

    private function directory(string $path): string
    {
        return ComposerPath::normalize($path)
            ?? throw new UserError('Include lookup directories must be project-relative paths.');
    }
}
