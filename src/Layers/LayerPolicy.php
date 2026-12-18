<?php

declare(strict_types=1);

namespace ArchUnitPHP\Layers;

use ArchUnitPHP\Common\FluentApi\RuleMood;

/** @internal */
final readonly class LayerPolicy
{
    /** @param list<string> $targets */
    public function __construct(public string $subject, public RuleMood $mood, public array $targets)
    {
    }
}
