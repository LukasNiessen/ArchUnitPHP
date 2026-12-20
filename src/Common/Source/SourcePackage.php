<?php

declare(strict_types=1);

namespace ArchUnitPHP\Common\Source;

/** @internal One selected Composer package with workspace-relative source identities. */
final readonly class SourcePackage
{
    /** @param array<string, string> $files */
    public function __construct(
        public string $name,
        public string $relativeRoot,
        public string $root,
        public ComposerManifest $manifest,
        public array $files,
    ) {
    }

    /** @param array<string, string> $files */
    public static function root(string $root, ComposerManifest $manifest, array $files): self
    {
        $name = $manifest->data['name'] ?? null;

        return new self(is_string($name) && $name !== '' ? $name : '<project>', '', $root, $manifest, $files);
    }
}
