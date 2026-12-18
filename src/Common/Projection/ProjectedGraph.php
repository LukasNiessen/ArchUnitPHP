<?php

declare(strict_types=1);

namespace ArchUnitPHP\Common\Projection;

final readonly class ProjectedGraph
{
    /**
     * @param list<ProjectedNode> $nodes
     * @param list<ProjectedEdge> $edges
     */
    public function __construct(public array $nodes, public array $edges)
    {
    }
}
