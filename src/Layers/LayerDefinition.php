<?php

declare(strict_types=1);

namespace ArchUnitPHP\Layers;

use ArchUnitPHP\Common\Error\UserError;

final readonly class LayerDefinition
{
    public function __construct(public string $name, public LayerSelector $selector)
    {
        if ($name === '' || trim($name) !== $name || preg_match('/[\p{Cc}\p{Cf}]/u', $name) !== 0) {
            throw new UserError('A layer name must be non-empty UTF-8 text without control characters.');
        }
    }
}
