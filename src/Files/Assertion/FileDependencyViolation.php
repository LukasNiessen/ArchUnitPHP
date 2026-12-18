<?php

declare(strict_types=1);

namespace ArchUnitPHP\Files\Assertion;

use ArchUnitPHP\Common\Assertion\RuleMetadata;
use ArchUnitPHP\Common\Assertion\Violation;
use ArchUnitPHP\Common\FluentApi\RuleMood;
use ArchUnitPHP\Common\Projection\ProjectedEdge;
use ArchUnitPHP\Common\Source\SourceLocation;

final readonly class FileDependencyViolation extends Violation
{
    public function __construct(RuleMetadata $rule, public ProjectedEdge $dependency, public RuleMood $mood)
    {
        $firstLine = null;
        foreach ($dependency->cumulatedEdges as $edge) {
            foreach ($edge->evidence as $item) {
                if ($item->line !== null && ($firstLine === null || $item->line < $firstLine)) {
                    $firstLine = $item->line;
                }
            }
        }

        parent::__construct($rule, new SourceLocation($dependency->sourceLabel, $firstLine));
    }

    public function kind(): string
    {
        return 'file-dependency';
    }

    protected function facts(): array
    {
        $evidence = [];
        foreach ($this->dependency->cumulatedEdges as $edge) {
            foreach ($edge->evidence as $item) {
                $evidence[] = [
                    'source' => $edge->source,
                    'target' => $edge->target,
                    'kind' => $item->kind->value,
                    'line' => $item->line,
                    'symbol' => $item->symbol,
                ];
            }
        }

        return ['target' => $this->dependency->targetLabel, 'mood' => $this->mood->value, 'evidence' => $evidence];
    }
}
