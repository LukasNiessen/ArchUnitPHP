<?php

declare(strict_types=1);

namespace ArchUnitPHP\Testing;

use ArchUnitPHP\Common\FluentApi\Checkable;
use ArchUnitPHP\Common\FluentApi\CheckOptions;

final class ArchAssert
{
    public static function passes(Checkable $rule, ?CheckOptions $options = null): void
    {
        $violations = $rule->check($options);
        if ($violations !== []) {
            throw new ArchitectureAssertionFailed(ViolationFormatter::format($violations), $violations);
        }
    }

    public static function fails(Checkable $rule, ?CheckOptions $options = null): void
    {
        if ($rule->check($options) === []) {
            throw new ArchitectureAssertionFailed('Expected an architecture violation, but the rule passed.');
        }
    }
}
