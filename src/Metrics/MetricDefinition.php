<?php

declare(strict_types=1);

namespace ArchUnitPHP\Metrics;

use ArchUnitPHP\Common\Error\UserError;

final readonly class MetricDefinition
{
    public function __construct(
        public string $id,
        public string $label,
        public string $description,
        public string $unit,
    ) {
        if (preg_match('/\A[a-z][a-z0-9]*(?:[.-][a-z0-9]+)*\z/', $id) !== 1) {
            throw new UserError('Metric identifiers use lowercase ASCII words separated by dots or hyphens.');
        }
        foreach ([$label, $description, $unit] as $text) {
            if (trim($text) === '' || str_contains($text, "\0") || preg_match('//u', $text) !== 1) {
                throw new UserError('Metric display metadata must be non-empty UTF-8 text.');
            }
        }
    }
}
