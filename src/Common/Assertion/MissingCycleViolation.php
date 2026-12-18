<?php

declare(strict_types=1);

namespace ArchUnitPHP\Common\Assertion;

final readonly class MissingCycleViolation extends Violation
{
    /** @param list<string> $subjects */
    public function __construct(RuleMetadata $rule, public array $subjects)
    {
        parent::__construct($rule);
    }

    public function kind(): string
    {
        return 'missing-cycle';
    }

    protected function facts(): array
    {
        return ['subjects' => $this->subjects];
    }
}
