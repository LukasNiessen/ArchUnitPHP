<?php

declare(strict_types=1);

namespace ArchUnitPHP\Common\Projection;

/** @internal */
final readonly class GroupedGraph
{
    /** @param list<NodeGroup> $groups */
    public function __construct(public array $groups, public ProjectedGraph $graph)
    {
    }
}
