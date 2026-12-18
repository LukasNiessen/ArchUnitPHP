<?php

declare(strict_types=1);

namespace ArchUnitPHP\Common\Assertion;

use ArchUnitPHP\Common\FluentApi\RuleMood;
use ArchUnitPHP\Common\Projection\ProjectedEdge;
use ArchUnitPHP\Common\Source\SourceLocation;

final readonly class ProjectedDependencyViolation extends Violation
{
    public function __construct(RuleMetadata $rule, public ProjectedEdge $dependency, public RuleMood $mood)
    {
        $first = $dependency->cumulatedEdges[0];
        parent::__construct($rule, new SourceLocation($first->source, $first->firstEvidenceLine()));
    }

    public function kind(): string
    {
        return 'projected-dependency';
    }

    protected function facts(): array
    {
        $evidence = [];
        foreach ($this->dependency->cumulatedEdges as $edge) {
            array_push($evidence, ...$edge->evidenceFacts());
        }

        return [
            'source' => $this->dependency->sourceLabel,
            'target' => $this->dependency->targetLabel,
            'mood' => $this->mood->value,
            'evidence' => $evidence,
        ];
    }
}
