<?php

declare(strict_types=1);

namespace ArchUnitPHP\Common\FluentApi;

enum RuleMood: string
{
    case Should = 'should';
    case ShouldNot = 'should-not';

    public function accepts(bool $predicate): bool
    {
        return $predicate === ($this === self::Should);
    }
}
