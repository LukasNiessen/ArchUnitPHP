<?php

declare(strict_types=1);

namespace ArchUnitPHP\Common\Extraction;

/** @internal Direct instance-property relationships from a named class or trait. */
final readonly class TypeCohesionFacts
{
    /**
     * @param list<string> $properties
     * @param array<string, list<string>> $methodProperties
     * @param list<string> $issues
     */
    public function __construct(
        public string $type,
        public array $properties,
        public array $methodProperties,
        public array $issues,
    ) {
    }
}
