<?php

declare(strict_types=1);

namespace ArchUnitPHP\Common\Assertion;

final readonly class EmptyTestViolation extends Violation
{
    public function __construct(RuleMetadata $rule)
    {
        parent::__construct($rule);
    }

    public function kind(): string
    {
        return 'empty-test';
    }

    /** @return array{} */
    protected function facts(): array
    {
        return [];
    }
}
