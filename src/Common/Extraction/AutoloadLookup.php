<?php

declare(strict_types=1);

namespace ArchUnitPHP\Common\Extraction;

final readonly class AutoloadLookup
{
    /** @param list<string> $paths */
    public function __construct(public AutoloadStatus $status, public array $paths = [])
    {
    }
}
