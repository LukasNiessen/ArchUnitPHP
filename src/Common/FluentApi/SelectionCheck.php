<?php

declare(strict_types=1);

namespace ArchUnitPHP\Common\FluentApi;

use ArchUnitPHP\Common\Assertion\EmptyTestViolation;
use ArchUnitPHP\Common\Assertion\RuleMetadata;
use ArchUnitPHP\Common\Assertion\Violation;
use ArchUnitPHP\Common\Logging\CheckLog;
use ArchUnitPHP\Common\Logging\LogEvent;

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
        CheckLog::write($options, LogEvent::Selection, ['rule' => $rule->id, 'subjects' => count($subjects)]);
        if ($subjects === []) {
            CheckLog::write($options, LogEvent::EmptySelection, [
                'rule' => $rule->id, 'allowed' => $options->allowEmptyTests,
            ]);
            return $options->allowEmptyTests ? [] : [new EmptyTestViolation($rule)];
        }

        $violations = $gather($subjects);
        usort($violations, static fn (Violation $left, Violation $right): int => $left->compare($right));

        return $violations;
    }
}
