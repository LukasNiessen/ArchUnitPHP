<?php

declare(strict_types=1);

namespace ArchUnitPHP\Common\Extraction;

/** @internal A literal path or a path anchored to the analyzed project by a magic constant. */
final readonly class IncludePath
{
    public function __construct(public string $value, public bool $projectAnchored = false)
    {
    }
}
