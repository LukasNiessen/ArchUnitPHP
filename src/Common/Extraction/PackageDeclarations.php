<?php

declare(strict_types=1);

namespace ArchUnitPHP\Common\Extraction;

use ArchUnitPHP\Common\Error\TechnicalError;
use ArchUnitPHP\Common\Source\ProjectLocator;
use ArchUnitPHP\Common\Source\ProjectSource;

/**
 * @internal The declarations of one installed package, parsed only for the files that a lookup consults.
 *
 * A lookup needs the package's `files` autoload entries, the files at its PSR candidate paths, and the
 * classmap files that can declare the requested short type name. A textual scan of the classmap files
 * lists those candidates. The AST extractor then reads only the candidates, so every answer matches a
 * parse of the whole package.
 */
final class PackageDeclarations
{
    /** A declaration keyword followed by a name. PHP keywords are case-insensitive. */
    private const DECLARED = '/\b(?:class|interface|trait|enum)\s+([A-Za-z_\x80-\xff][A-Za-z0-9_\x80-\xff]*)/i';

    /** A comment between a declaration keyword and its name, which hides the name from DECLARED. */
    private const COMMENTED = '~\b(?:class|interface|trait|enum)\s*(?:/\*|//|#(?!\[))~i';

    private readonly ComposerAutoloadIndex $index;
    private readonly string $structure;

    /** @var array<string, list<SymbolDeclaration>> */
    private array $declarations = [];

    /** @var array<string, string> Content hash of every file whose bytes informed an answer. */
    private array $hashes = [];

    /** @var array<string, list<string>>|null Lowercase short type name to the classmap paths naming it. */
    private ?array $shortNames = null;

    /** @var list<string> Classmap paths whose declarations the textual scan cannot rule out. */
    private array $unindexed = [];

    /** @var array<string, true>|null */
    private ?array $fileSymbols = null;

    private function __construct(private readonly ProjectSource $source, private readonly AstExtractor $extractor)
    {
        $this->structure = self::structure($source);
        $this->index = ComposerAutoloadIndex::onDemand(
            $source->manifest,
            $source->paths(),
            $this->declarationsIn(...),
            $this->candidates(...),
        );
    }

    public static function locate(string $root, AstExtractor $extractor): self
    {
        return new self(self::discover($root), $extractor);
    }

    public function declares(SymbolKind $kind, string $name): bool
    {
        return isset($this->fileSymbols()[$kind->key($name)])
            || ($kind === SymbolKind::Type && $this->index->lookup($name)->status === AutoloadStatus::Found);
    }

    /** Whether the manifest, the discovered paths and every file read so far are unchanged. */
    public function isFresh(): bool
    {
        try {
            $current = self::discover($this->source->root);
            if (self::structure($current) !== $this->structure) {
                return false;
            }

            foreach ($this->hashes as $path => $hash) {
                if (hash('sha256', $current->read($path)) !== $hash) {
                    return false;
                }
            }
        } catch (TechnicalError) {
            return false;
        }

        return true;
    }

    /** A folder that the package declares but does not ship declares nothing, as for Composer's autoloader. */
    private static function discover(string $root): ProjectSource
    {
        return (new ProjectLocator(skipMissingAutoloadPaths: true))
            ->locate($root, includeDev: false, honorArchIgnore: false);
    }

    private static function structure(ProjectSource $source): string
    {
        return hash('sha256', serialize([$source->root, $source->manifest->data, $source->files]));
    }

    /** @return array<string, true> */
    private function fileSymbols(): array
    {
        if ($this->fileSymbols === null) {
            $symbols = [];
            foreach ($this->index->files as $path) {
                foreach ($this->declarationsIn($path) as $declaration) {
                    $kind = $declaration->kind->symbolKind();
                    if ($kind !== null) {
                        $symbols[$kind->key($declaration->name)] = true;
                    }
                }
            }
            $this->fileSymbols = $symbols;
        }

        return $this->fileSymbols;
    }

    /** @return list<SymbolDeclaration> */
    private function declarationsIn(string $path): array
    {
        if (!isset($this->source->files[$path])) {
            return [];
        }

        return $this->declarations[$path] ??= $this->extractor->extract($path, $this->read($path))->declarations;
    }

    /** @return list<string> */
    private function candidates(string $shortName): array
    {
        if ($this->shortNames === null) {
            $this->shortNames = [];
            foreach ($this->source->paths() as $path) {
                if (!$this->index->isClassmapped($path)) {
                    continue;
                }

                $contents = $this->read($path);
                if (
                    preg_match(self::COMMENTED, $contents) !== 0
                    || preg_match_all(self::DECLARED, $contents, $matches) === false
                ) {
                    // A hidden name, or a regex engine failure, makes the file a candidate for every name.
                    $this->unindexed[] = $path;
                    continue;
                }
                foreach (array_unique(array_map(strtolower(...), $matches[1])) as $name) {
                    $this->shortNames[$name][] = $path;
                }
            }
        }

        $paths = array_values(array_unique([...$this->shortNames[$shortName] ?? [], ...$this->unindexed]));
        sort($paths, SORT_STRING);

        return $paths;
    }

    private function read(string $path): string
    {
        $contents = $this->source->read($path);
        $this->hashes[$path] = hash('sha256', $contents);

        return $contents;
    }
}
