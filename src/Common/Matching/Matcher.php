<?php

declare(strict_types=1);

namespace ArchUnitPHP\Common\Matching;

use ArchUnitPHP\Common\Error\UserError;

final readonly class Matcher
{
    /** @param non-empty-list<Pattern> $alternatives */
    private function __construct(public MatchTarget $target, private array $alternatives)
    {
    }

    public static function for(MatchTarget $target, Pattern|string ...$patterns): self
    {
        if ($patterns === []) {
            throw new UserError('A selector needs at least one pattern.');
        }

        $alternatives = [];
        foreach ($patterns as $pattern) {
            $alternatives[] = $target->compile($pattern);
        }

        return new self($target, $alternatives);
    }

    public static function fileName(Pattern|string ...$patterns): self
    {
        return self::for(MatchTarget::FileName, ...$patterns);
    }

    public static function folder(Pattern|string ...$patterns): self
    {
        return self::for(MatchTarget::Folder, ...$patterns);
    }

    public static function path(Pattern|string ...$patterns): self
    {
        return self::for(MatchTarget::Path, ...$patterns);
    }

    public static function namespace(Pattern|string ...$patterns): self
    {
        return self::for(MatchTarget::NamespaceName, ...$patterns);
    }

    public static function typeName(Pattern|string ...$patterns): self
    {
        return self::for(MatchTarget::TypeName, ...$patterns);
    }

    public function matches(string $value): bool
    {
        $subject = $this->target->subject($value);
        foreach ($this->alternatives as $pattern) {
            if ($pattern->matches($subject)) {
                return true;
            }
        }

        return false;
    }

    /** @return list<array{syntax: string, value: string}> */
    public function patterns(): array
    {
        return array_map(static fn (Pattern $pattern): array => $pattern->describe(), $this->alternatives);
    }
}
