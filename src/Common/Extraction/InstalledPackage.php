<?php

declare(strict_types=1);

namespace ArchUnitPHP\Common\Extraction;

use ArchUnitPHP\Common\Source\AutoloadPaths;

/** @internal */
final class InstalledPackage
{
    private ?PackageDeclarations $declarations = null;

    public function __construct(
        public readonly string $name,
        public readonly string $directory,
        private readonly string $absolute,
        private readonly AutoloadPaths $autoload,
    ) {
    }

    public function declares(SymbolKind $kind, string $name, AstExtractor $extractor): bool
    {
        if (!$this->mayLoad($kind, $name)) {
            return false;
        }

        $this->declarations ??= PackageDeclarations::locate($this->absolute, $extractor);

        return $this->declarations->declares($kind, $name);
    }

    public function isFresh(): bool
    {
        return $this->declarations?->isFresh() ?? true;
    }

    private function mayLoad(SymbolKind $kind, string $name): bool
    {
        if ($this->autoload->files !== []) {
            return true;
        }

        if ($kind !== SymbolKind::Type) {
            return false;
        }

        if ($this->autoload->classmap !== []) {
            return true;
        }

        foreach ([$this->autoload->psr4, $this->autoload->psr0] as $prefixes) {
            foreach ($prefixes as $prefix => $roots) {
                if ($roots !== [] && str_starts_with($name, $prefix)) {
                    return true;
                }
            }
        }

        return false;
    }
}
