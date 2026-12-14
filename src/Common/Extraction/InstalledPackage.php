<?php

declare(strict_types=1);

namespace ArchUnitPHP\Common\Extraction;

use ArchUnitPHP\Common\Source\AutoloadPaths;
use ArchUnitPHP\Common\Source\ProjectLocator;

/** @internal */
final class InstalledPackage
{
    private ?ComposerAutoloadIndex $index = null;

    /** @var array<string, true> */
    private array $fileSymbols = [];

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

        $index = $this->index ??= $this->analyze($extractor);

        return isset($this->fileSymbols[$kind->key($name)])
            || ($kind === SymbolKind::Type && $index->lookup($name)->status === AutoloadStatus::Found);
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

    private function analyze(AstExtractor $extractor): ComposerAutoloadIndex
    {
        $project = (new ProjectLocator())->locate($this->absolute, includeDev: false);
        $facts = [];
        foreach ($project->paths() as $path) {
            $facts[$path] = $extractor->extract($path, $project->read($path));
        }

        $index = new ComposerAutoloadIndex($project->manifest, $facts, includeDev: false);
        foreach ($index->files as $path) {
            foreach ($facts[$path]->declarations ?? [] as $declaration) {
                $kind = $declaration->kind->symbolKind();
                if ($kind !== null) {
                    $this->fileSymbols[$kind->key($declaration->name)] = true;
                }
            }
        }

        return $index;
    }
}
