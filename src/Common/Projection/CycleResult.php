<?php

declare(strict_types=1);

namespace ArchUnitPHP\Common\Projection;

final readonly class CycleResult
{
    /** @param list<list<string>> $cycles Each closed cycle repeats its first label at the end. */
    public function __construct(public array $cycles, public bool $truncated)
    {
    }
}
