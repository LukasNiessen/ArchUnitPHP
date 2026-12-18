<?php

declare(strict_types=1);

namespace ArchUnitPHP\Common\Extraction;

use ArchUnitPHP\Common\Projection\ImportKind;
use ArchUnitPHP\Common\Source\SourceLocation;

final readonly class SymbolReference
{
    /** $fallbackName is the global fallback for an unqualified function or constant in a namespace. */
    public function __construct(
        public SymbolKind $kind,
        public ImportKind $importKind,
        public string $name,
        public SourceLocation $location,
        public ?string $fallbackName = null,
        public ?string $sourceType = null,
        public string $sourceNamespace = '',
    ) {
    }
}
