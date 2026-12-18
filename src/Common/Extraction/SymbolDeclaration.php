<?php

declare(strict_types=1);

namespace ArchUnitPHP\Common\Extraction;

use ArchUnitPHP\Common\Source\SourceLocation;

final readonly class SymbolDeclaration
{
    public function __construct(
        public DeclarationKind $kind,
        public string $name,
        public SourceLocation $location,
        public ?TypeDeclarationDetails $typeDetails = null,
    ) {
    }
}
