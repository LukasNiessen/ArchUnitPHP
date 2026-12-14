<?php

declare(strict_types=1);

namespace ArchUnitPHP\Common\Source;

use ArchUnitPHP\Common\Error\SourceError;

final readonly class AutoloadPaths
{
    /**
     * @param array<string, list<string>> $psr4
     * @param array<string, list<string>> $psr0
     * @param list<string> $classmap
     * @param list<string> $files
     * @param list<string> $excludeFromClassmap
     */
    private function __construct(
        public array $psr4,
        public array $psr0,
        public array $classmap,
        public array $files,
        public array $excludeFromClassmap,
    ) {
    }

    public static function fromManifest(mixed $value, string $key): self
    {
        if (!is_array($value)) {
            throw new SourceError("Composer $key must be an object.", 'composer.json');
        }

        return new self(
            self::prefixes($value['psr-4'] ?? [], "$key.psr-4"),
            self::prefixes($value['psr-0'] ?? [], "$key.psr-0"),
            self::paths($value['classmap'] ?? [], "$key.classmap"),
            self::paths($value['files'] ?? [], "$key.files"),
            self::paths($value['exclude-from-classmap'] ?? [], "$key.exclude-from-classmap"),
        );
    }

    /** @return list<string> */
    public function roots(): array
    {
        $paths = [...$this->classmap, ...$this->files];
        foreach ([$this->psr4, $this->psr0] as $prefixes) {
            foreach ($prefixes as $roots) {
                $paths = [...$paths, ...$roots];
            }
        }

        return array_values(array_unique($paths));
    }

    /** @return array<string, list<string>> */
    private static function prefixes(mixed $value, string $key): array
    {
        if (!is_array($value)) {
            throw new SourceError("Composer $key must be an object.", 'composer.json');
        }

        $prefixes = [];
        foreach ($value as $prefix => $paths) {
            if (!is_string($prefix)) {
                throw new SourceError("Composer $key must have string prefixes.", 'composer.json');
            }

            $prefixes[$prefix] = self::paths(is_string($paths) ? [$paths] : $paths, $key);
        }

        return $prefixes;
    }

    /** @return list<string> */
    private static function paths(mixed $value, string $key): array
    {
        if (!is_array($value) || !array_is_list($value)) {
            throw new SourceError("Composer $key must contain a list of paths.", 'composer.json');
        }

        $paths = [];
        foreach ($value as $path) {
            if (!is_string($path)) {
                throw new SourceError("Composer $key must contain only string paths.", 'composer.json');
            }

            $paths[] = $path;
        }

        return $paths;
    }
}
