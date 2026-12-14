<?php

declare(strict_types=1);

namespace ArchUnitPHP\Common\Source;

use ArchUnitPHP\Common\Error\SourceError;
use JsonException;

final readonly class ComposerManifest
{
    /** @param array<array-key, mixed> $data */
    private function __construct(
        public array $data,
        public AutoloadPaths $autoload,
        public AutoloadPaths $autoloadDev,
        public string $vendorDirectory,
    ) {
    }

    public static function read(string $path): self
    {
        if (is_link($path)) {
            throw new SourceError('A Composer manifest cannot be a symbolic link.', 'composer.json');
        }

        $source = @file_get_contents($path);
        if ($source === false) {
            throw new SourceError('Cannot read the Composer manifest.', 'composer.json');
        }

        try {
            $data = json_decode($source, true, flags: JSON_THROW_ON_ERROR);
        } catch (JsonException $error) {
            throw new SourceError('The Composer manifest contains invalid JSON.', 'composer.json', $error);
        }

        if (!is_array($data) || !str_starts_with(ltrim($source), '{')) {
            throw new SourceError('The Composer manifest must be a JSON object.', 'composer.json');
        }

        $config = $data['config'] ?? [];
        if (!is_array($config)) {
            throw new SourceError('Composer config must be an object.', 'composer.json');
        }

        $vendorDirectory = $config['vendor-dir'] ?? 'vendor';
        if (!is_string($vendorDirectory) || $vendorDirectory === '') {
            throw new SourceError('Composer config.vendor-dir must be a non-empty path.', 'composer.json');
        }

        return new self(
            $data,
            AutoloadPaths::fromManifest($data['autoload'] ?? [], 'autoload'),
            AutoloadPaths::fromManifest($data['autoload-dev'] ?? [], 'autoload-dev'),
            $vendorDirectory,
        );
    }
}
