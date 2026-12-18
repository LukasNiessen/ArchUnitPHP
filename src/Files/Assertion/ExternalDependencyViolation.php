<?php

declare(strict_types=1);

namespace ArchUnitPHP\Files\Assertion;

use ArchUnitPHP\Common\Assertion\RuleMetadata;
use ArchUnitPHP\Common\Assertion\Violation;
use ArchUnitPHP\Common\FluentApi\RuleMood;
use ArchUnitPHP\Common\Projection\Edge;
use ArchUnitPHP\Common\Source\SourceLocation;

final readonly class ExternalDependencyViolation extends Violation
{
    public function __construct(RuleMetadata $rule, public Edge $dependency, public RuleMood $mood)
    {
        $line = $dependency->firstEvidenceLine();
        parent::__construct($rule, new SourceLocation($dependency->source, $line));
    }

    public function kind(): string
    {
        return 'external-dependency';
    }

    protected function facts(): array
    {
        return [
            'target' => $this->dependency->target,
            'targetKind' => $this->dependency->targetKind->value,
            'mood' => $this->mood->value,
            'evidence' => $this->dependency->evidenceFacts(),
        ];
    }
}
