<?php

declare(strict_types=1);

namespace ArchUnitPHP\Common\Matching;

final readonly class PatternSet
{
    /** @param list<Matcher> $matchers */
    private function __construct(private array $matchers)
    {
    }

    public static function all(): self
    {
        return new self([]);
    }

    public function with(MatchTarget $target, Pattern|string ...$patterns): self
    {
        return new self([...$this->matchers, Matcher::for($target, ...$patterns)]);
    }

    /** @param callable(MatchTarget): ?string $valueFor Provides a file path or a PHP name for each target. */
    public function matches(callable $valueFor): bool
    {
        foreach ($this->matchers as $matcher) {
            $value = $valueFor($matcher->target);
            if ($value === null || !$matcher->matches($value)) {
                return false;
            }
        }

        return true;
    }
}
