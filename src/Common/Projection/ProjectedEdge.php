<?php

declare(strict_types=1);

namespace ArchUnitPHP\Common\Projection;

final readonly class ProjectedEdge
{
    /** @param non-empty-list<Edge> $cumulatedEdges */
    public function __construct(public string $sourceLabel, public string $targetLabel, public array $cumulatedEdges)
    {
    }
}
