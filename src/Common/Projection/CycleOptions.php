<?php

declare(strict_types=1);

namespace ArchUnitPHP\Common\Projection;

use ArchUnitPHP\Common\Error\UserError;

final readonly class CycleOptions
{
    public function __construct(public int $maxCycles = 1000, public bool $includeSelfLoops = false)
    {
        if ($maxCycles < 1) {
            throw new UserError('The cycle limit must be positive.');
        }
    }
}
