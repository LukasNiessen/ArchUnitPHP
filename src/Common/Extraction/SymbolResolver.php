<?php

declare(strict_types=1);

namespace ArchUnitPHP\Common\Extraction;

/** @internal */
final class SymbolResolver implements SymbolLookup
{
    /** @var array<string, list<SymbolDeclaration>> */
    private array $index = [];

    /** @param iterable<FileFacts> $factsByFile */
    public function __construct(iterable $factsByFile, private readonly ?ComposerAutoloadIndex $autoload = null)
    {
        foreach ($factsByFile as $facts) {
            foreach ($facts->declarations as $declaration) {
                $kind = $declaration->kind->symbolKind();
                if ($kind !== null) {
                    $this->index[$kind->key($declaration->name)][] = $declaration;
                }
            }
        }

        foreach ($this->index as &$declarations) {
            if (count($declarations) > 1) {
                usort($declarations, static function (SymbolDeclaration $first, SymbolDeclaration $second): int {
                    return strcmp($first->location->path, $second->location->path)
                        ?: (($first->location->line ?? 0) <=> ($second->location->line ?? 0))
                        ?: strcmp($first->name, $second->name)
                        ?: strcmp($first->kind->value, $second->kind->value);
                });
            }
        }
    }

    public function resolve(SymbolReference $reference): SymbolResolution
    {
        $candidates = $this->index[$reference->kind->key($reference->name)] ?? [];
        if ($candidates === [] && $reference->fallbackName !== null) {
            $candidates = $this->index[$reference->kind->key($reference->fallbackName)] ?? [];
        }

        $autoload = $reference->kind === SymbolKind::Type ? $this->autoload?->lookup($reference->name) : null;
        $status = match (true) {
            count($candidates) > 1 || $autoload?->status === AutoloadStatus::Ambiguous => ResolutionStatus::Ambiguous,
            $autoload?->status === AutoloadStatus::CaseMismatch => ResolutionStatus::CaseMismatch,
            $candidates === [] => ResolutionStatus::Unresolved,
            default => ResolutionStatus::Resolved,
        };

        return new SymbolResolution($reference, $status, $candidates, $autoload);
    }

    /** @return list<SymbolDeclaration> */
    public function duplicateDeclarations(): array
    {
        $duplicates = [];
        foreach ($this->index as $declarations) {
            if (count($declarations) > 1) {
                foreach ($declarations as $declaration) {
                    $duplicates[] = $declaration;
                }
            }
        }

        return $duplicates;
    }
}
