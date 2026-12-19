<?php

declare(strict_types=1);

namespace ArchUnitPHP\Metrics;

use ArchUnitPHP\Common\Error\UserError;

final readonly class CohesionInput
{
    /**
     * @param list<string> $properties
     * @param array<string, list<string>> $methodProperties
     * @param list<string> $issues
     */
    public function __construct(
        public array $properties,
        public array $methodProperties,
        public array $issues = [],
    ) {
        if (count($properties) !== count(array_unique($properties))) {
            throw new UserError('Cohesion input properties must be distinct.');
        }
        foreach ($methodProperties as $accesses) {
            if (count($accesses) !== count(array_unique($accesses)) || array_diff($accesses, $properties) !== []) {
                throw new UserError('Each method must reference a distinct subset of the input properties.');
            }
        }
    }
}
