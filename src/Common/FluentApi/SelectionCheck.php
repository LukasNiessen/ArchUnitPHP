<?php

declare(strict_types=1);

namespace ArchUnitPHP\Common\FluentApi;

use ArchUnitPHP\Common\Assertion\EmptyTestViolation;
use ArchUnitPHP\Common\Assertion\RuleMetadata;
use ArchUnitPHP\Common\Assertion\Violation;

/** @internal Shared empty-subject and result-ordering contract for rule terminals. */
final class SelectionCheck
{
    /**
     * @template T
     * @param list<T> $subjects
     * @param callable(non-empty-list<T>): list<Violation> $gather
     * @return list<Violation>
     */
    public static function evaluate(
        array $subjects,
        RuleMetadata $rule,
        CheckOptions $options,
        callable $gather,
    ): array {
        if ($subjects === []) {
            return $options->allowEmptyTests ? [] : [new EmptyTestViolation($rule)];
        }

        $violations = $gather($subjects);
        usort($violations, static fn (Violation $left, Violation $right): int => $left->compare($right));

        return $violations;
    }
}
