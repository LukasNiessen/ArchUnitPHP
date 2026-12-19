<?php

declare(strict_types=1);

namespace ArchUnitPHP\Common\Extraction;

/** @internal Extracted declaration or member occurrence, attributed to its lexical scope. */
final readonly class StructureElement
{
    public function __construct(
        public StructureKind $kind,
        public string $namespace,
        public ?string $ownerType,
        public bool $conditional = false,
        public bool $abstract = false,
    ) {
    }
}
