<?php

declare(strict_types=1);

namespace ArchUnitPHP\Common\Extraction;

use ArchUnitPHP\Common\Error\AnalysisDiagnostic;

final readonly class FileFacts
{
    /**
     * @param list<SymbolDeclaration> $declarations
     * @param list<SymbolReference> $references
     * @param list<IncludeReference> $includes
     * @param list<AnalysisDiagnostic> $diagnostics
     * @param list<SuppressedReference> $suppressed
     */
    public function __construct(
        public array $declarations,
        public array $references,
        public array $includes = [],
        public array $diagnostics = [],
        public array $suppressed = [],
    ) {
    }
}
