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

    /** @param callable(MatchTarget): (string|list<string>|null) $valueFor */
    public function matches(callable $valueFor): bool
    {
        foreach ($this->matchers as $matcher) {
            $value = $valueFor($matcher->target);
            if ($value === null) {
                return false;
            }
            $candidates = is_array($value) ? $value : [$value];
            $matched = false;
            foreach ($candidates as $candidate) {
                if ($matcher->matches($candidate)) {
                    $matched = true;
                    break;
                }
            }
            if (!$matched) {
                return false;
            }
        }

        return true;
    }
}
