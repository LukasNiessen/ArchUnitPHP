<?php

declare(strict_types=1);

namespace ArchUnitPHP\Testing\PHPUnit;

use ArchUnitPHP\Common\Assertion\Violation;
use ArchUnitPHP\Common\Error\UserError;
use ArchUnitPHP\Common\FluentApi\Checkable;
use ArchUnitPHP\Common\FluentApi\CheckOptions;
use ArchUnitPHP\Testing\ViolationFormatter;
use PHPUnit\Framework\Constraint\Constraint;

final class ArchitectureConstraint extends Constraint
{
    /** @var list<Violation> */
    private array $violations = [];

    public function __construct(
        private readonly bool $expectPassing = true,
        private readonly ?CheckOptions $options = null,
    ) {
    }

    public function toString(): string
    {
        return $this->expectPassing ? 'passes the architecture check' : 'violates the architecture rule';
    }

    protected function matches(mixed $other): bool
    {
        $this->violations = [];
        if (!$other instanceof Checkable) {
            throw new UserError('An architecture constraint requires a complete architecture rule.');
        }

        $this->violations = $other->check($this->options);

        return ($this->violations === []) === $this->expectPassing;
    }

    protected function failureDescription(mixed $other): string
    {
        return 'the supplied rule ' . $this->toString();
    }

    protected function additionalFailureDescription(mixed $other): string
    {
        return ViolationFormatter::format($this->violations);
    }
}
