<?php

declare(strict_types=1);

namespace ArchUnitPHP\Testing;

use ArchUnitPHP\Common\Assertion\Violation;
use AssertionError;

final class ArchitectureAssertionFailed extends AssertionError
{
    /** @param list<Violation> $violations */
    public function __construct(string $message, public readonly array $violations = [])
    {
        parent::__construct($message);
    }
}
