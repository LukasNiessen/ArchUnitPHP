<?php

declare(strict_types=1);

namespace ArchUnitPHP\Common\Extraction;

/** @internal */
interface SymbolLookup
{
    public function resolve(SymbolReference $reference): SymbolResolution;

    /** @return list<SymbolDeclaration> */
    public function duplicateDeclarations(): array;
}
