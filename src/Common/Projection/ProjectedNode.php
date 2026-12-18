<?php

declare(strict_types=1);

namespace ArchUnitPHP\Common\Projection;

final readonly class ProjectedNode
{
    /**
     * @param list<ProjectedEdge> $incoming
     * @param list<ProjectedEdge> $outgoing
     */
    public function __construct(public string $label, public array $incoming, public array $outgoing)
    {
    }
}
