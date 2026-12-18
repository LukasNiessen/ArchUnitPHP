<?php

declare(strict_types=1);

namespace ArchUnitPHP\Common\Projection;

use ArchUnitPHP\Common\Error\UserError;

final readonly class MappedEdge
{
    public function __construct(public string $sourceLabel, public string $targetLabel)
    {
        foreach ([$sourceLabel, $targetLabel] as $label) {
            if ($label === '' || str_contains($label, "\0") || preg_match('//u', $label) !== 1) {
                throw new UserError('Projected labels must be non-empty UTF-8 strings.');
            }
        }
    }
}
