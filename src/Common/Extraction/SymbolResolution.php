<?php

declare(strict_types=1);

namespace ArchUnitPHP\Common\Extraction;

final readonly class SymbolResolution
{
    /** @param list<SymbolDeclaration> $candidates */
    public function __construct(
        public SymbolReference $reference,
        public ResolutionStatus $status,
        public array $candidates = [],
        public ?AutoloadLookup $autoload = null,
    ) {
    }

    public function target(): ?SymbolDeclaration
    {
        return $this->status === ResolutionStatus::Resolved ? ($this->candidates[0] ?? null) : null;
    }
}
