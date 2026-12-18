<?php

declare(strict_types=1);

namespace ArchUnitPHP\Common\Projection;

use ArchUnitPHP\Common\Error\UserError;

final readonly class CycleWitness
{
    /** @var non-empty-list<string> */
    public array $path;

    /** @param non-empty-list<ProjectedEdge> $edges */
    public function __construct(public array $edges)
    {
        $path = [$edges[0]->sourceLabel];
        foreach ($edges as $edge) {
            if ($edge->sourceLabel !== $path[count($path) - 1]) {
                throw new UserError('A cycle witness must contain contiguous dependencies.');
            }
            $path[] = $edge->targetLabel;
        }
        if ($path[count($path) - 1] !== $path[0]) {
            throw new UserError('A cycle witness must be closed.');
        }

        $this->path = $path;
    }
}
