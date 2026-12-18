<?php

declare(strict_types=1);

namespace ArchUnitPHP\Common\Assertion;

use ArchUnitPHP\Common\Projection\CycleWitness;
use ArchUnitPHP\Common\Source\SourceLocation;

final readonly class CycleViolation extends Violation
{
    public function __construct(RuleMetadata $rule, public CycleWitness $cycle, public bool $truncated = false)
    {
        $first = $cycle->edges[0]->cumulatedEdges[0];
        $line = $first->evidence[0]->line ?? null;
        parent::__construct($rule, new SourceLocation($first->source, $line));
    }

    public function kind(): string
    {
        return 'dependency-cycle';
    }

    protected function facts(): array
    {
        $edges = [];
        foreach ($this->cycle->edges as $edge) {
            $evidence = [];
            foreach ($edge->cumulatedEdges as $original) {
                array_push($evidence, ...$original->evidenceFacts());
            }
            $edges[] = ['source' => $edge->sourceLabel, 'target' => $edge->targetLabel, 'evidence' => $evidence];
        }

        return ['path' => $this->cycle->path, 'edges' => $edges, 'truncated' => $this->truncated];
    }
}
