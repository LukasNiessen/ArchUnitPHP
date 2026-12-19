<?php

declare(strict_types=1);

namespace ArchUnitPHP\Common\Matching;

final readonly class PatternSet
{
    /**
     * @param list<Matcher> $matchers
     * @param list<Matcher> $exclusions
     */
    private function __construct(private array $matchers, private array $exclusions)
    {
    }

    public static function all(): self
    {
        return new self([], []);
    }

    public function with(MatchTarget $target, Pattern|string ...$patterns): self
    {
        return new self([...$this->matchers, Matcher::for($target, ...$patterns)], $this->exclusions);
    }

    public function excluding(MatchTarget $target, Pattern|string ...$patterns): self
    {
        return new self($this->matchers, [...$this->exclusions, Matcher::for($target, ...$patterns)]);
    }

    public function except(MatchTarget $defaultTarget, Pattern|string ...$patterns): self
    {
        $last = $this->matchers[count($this->matchers) - 1] ?? null;

        return $this->excluding($last->target ?? $defaultTarget, ...$patterns);
    }

    /** @param callable(MatchTarget): (string|list<string>|null) $valueFor */
    public function matches(callable $valueFor): bool
    {
        foreach ($this->matchers as $matcher) {
            if (!self::matchesAny($matcher, $valueFor)) {
                return false;
            }
        }
        foreach ($this->exclusions as $matcher) {
            if (self::matchesAny($matcher, $valueFor)) {
                return false;
            }
        }

        return true;
    }

    /** @param callable(MatchTarget): (string|list<string>|null) $valueFor */
    private static function matchesAny(Matcher $matcher, callable $valueFor): bool
    {
        $value = $valueFor($matcher->target);
        if ($value === null) {
            return false;
        }
        foreach (is_array($value) ? $value : [$value] as $candidate) {
            if ($matcher->matches($candidate)) {
                return true;
            }
        }

        return false;
    }
}
