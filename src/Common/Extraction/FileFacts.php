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
     * @param list<string> $namespaces Empty string represents the global namespace.
     * @param list<StructureElement> $structure
     * @param list<TypeCohesionFacts> $cohesion
     */
    public function __construct(
        public array $declarations,
        public array $references,
        public array $includes = [],
        public array $diagnostics = [],
        public array $suppressed = [],
        public array $namespaces = [''],
        public array $structure = [],
        public array $cohesion = [],
    ) {
    }
}
