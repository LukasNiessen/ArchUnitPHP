<?php

declare(strict_types=1);

namespace ArchUnitPHP\Common\Projection;

/** @internal */
final readonly class NodeGroup
{
    /**
     * @param list<string> $files
     * @param list<string> $sourceLabels
     */
    public function __construct(public string $name, public array $files, public array $sourceLabels)
    {
    }
}
