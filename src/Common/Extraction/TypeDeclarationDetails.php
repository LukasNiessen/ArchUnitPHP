<?php

declare(strict_types=1);

namespace ArchUnitPHP\Common\Extraction;

/** @internal Statically declared type metadata, independent of the PHP parser. */
final readonly class TypeDeclarationDetails
{
    /**
     * @param list<string> $attributes
     * @param list<string> $parents
     * @param list<string> $interfaces
     */
    public function __construct(
        public array $attributes,
        public array $parents,
        public array $interfaces,
        public bool $conditional = false,
    ) {
    }
}
