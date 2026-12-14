<?php

declare(strict_types=1);

namespace ArchUnitPHP\Common\Extraction;

final readonly class FileFacts
{
    /**
     * @param list<SymbolDeclaration> $declarations
     * @param list<SymbolReference> $references
     */
    public function __construct(public array $declarations, public array $references)
    {
    }
}
