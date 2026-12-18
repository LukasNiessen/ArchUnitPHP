<?php

declare(strict_types=1);

namespace ArchUnitPHP\Slices;

use ArchUnitPHP\Common\Assertion\RuleMetadata;
use ArchUnitPHP\Common\Assertion\Violation;
use ArchUnitPHP\Common\Projection\ProjectedEdge;
use ArchUnitPHP\Common\Source\SourceLocation;

final readonly class DiagramViolation extends Violation
{
    public function __construct(
        RuleMetadata $rule,
        public DiagramDifference $difference,
        public ?string $source = null,
        public ?string $target = null,
        public ?ProjectedEdge $dependency = null,
    ) {
        $first = $dependency?->cumulatedEdges[0];
        parent::__construct($rule, $first === null ? null : new SourceLocation(
            $first->source,
            $first->firstEvidenceLine(),
        ));
    }

    public function kind(): string
    {
        return 'slice-diagram-' . $this->difference->value;
    }

    protected function facts(): array
    {
        $evidence = [];
        foreach ($this->dependency->cumulatedEdges ?? [] as $edge) {
            array_push($evidence, ...$edge->evidenceFacts());
        }

        return ['difference' => $this->difference->value, 'source' => $this->source, 'target' => $this->target,
            'evidence' => $evidence];
    }
}
