<?php

declare(strict_types=1);

namespace ArchUnitPHP\Common\Matching;

use ArchUnitPHP\Common\Error\UserError;

final readonly class PatternSet
{
    /** @param list<array{MatchTarget, non-empty-list<Pattern>}> $groups */
    private function __construct(private array $groups)
    {
    }

    public static function all(): self
    {
        return new self([]);
    }

    public function with(MatchTarget $target, Pattern|string ...$patterns): self
    {
        if ($patterns === []) {
            throw new UserError('A selector needs at least one pattern.');
        }

        $group = [];
        foreach ($patterns as $pattern) {
            $group[] = $target->compile($pattern);
        }

        return new self([...$this->groups, [$target, $group]]);
    }

    /** @param callable(MatchTarget): ?string $valueFor Provides a file path or a PHP name for each target. */
    public function matches(callable $valueFor): bool
    {
        foreach ($this->groups as [$target, $group]) {
            $value = $valueFor($target);
            if ($value === null || !self::matchesAny($group, $target->subject($value))) {
                return false;
            }
        }

        return true;
    }

    /** @param non-empty-list<Pattern> $group */
    private static function matchesAny(array $group, string $subject): bool
    {
        foreach ($group as $pattern) {
            if ($pattern->matches($subject)) {
                return true;
            }
        }

        return false;
    }
}
