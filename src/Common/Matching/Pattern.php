<?php

declare(strict_types=1);

namespace ArchUnitPHP\Common\Matching;

use ArchUnitPHP\Common\Error\TechnicalError;
use ArchUnitPHP\Common\Error\UserError;

final readonly class Pattern
{
    private function __construct(private string $expression, private string $syntax, private string $value)
    {
        if (str_contains($value, "\0") || preg_match('//u', $value) !== 1) {
            throw new UserError('Pattern text must be valid UTF-8.');
        }

        if (@preg_match($expression, '') === false) {
            throw new UserError('Invalid PCRE pattern.');
        }
    }

    public static function glob(string $glob): self
    {
        if ($glob === '' || str_contains($glob, "\0") || preg_match('//u', $glob) !== 1) {
            throw new UserError('A glob must be a non-empty UTF-8 string.');
        }

        $expression = '';
        $length = strlen($glob);
        for ($offset = 0; $offset < $length; $offset++) {
            $character = $glob[$offset];
            $next = $glob[$offset + 1] ?? '';

            if ($character === '\\') {
                if (!in_array($next, ['*', '?', '\\'], true)) {
                    throw new UserError('A glob can escape only *, ? or a backslash.');
                }

                $expression .= preg_quote($next, '~');
                $offset++;
            } elseif ($character === '/' && $offset === $length - 3 && $next === '*' && $glob[$offset + 2] === '*') {
                $expression .= '(?:/.*)?';
                break;
            } elseif ($character === '*' && $next === '*') {
                $atSegmentStart = $offset === 0 || $glob[$offset - 1] === '/';
                if ($atSegmentStart && ($glob[$offset + 2] ?? '') === '/') {
                    $expression .= '(?:[^/]+/)*';
                    $offset += 2;
                } else {
                    $expression .= '.*';
                    $offset++;
                }
            } else {
                $expression .= match ($character) {
                    '*' => '[^/]*',
                    '?' => '[^/]',
                    default => preg_quote($character, '~'),
                };
            }
        }

        return new self('~\A' . $expression . '\z~su', 'glob', $glob);
    }

    public static function regex(string $expression): self
    {
        return new self($expression, 'regex', $expression);
    }

    public static function literal(string $value): self
    {
        return new self('~\A' . preg_quote($value, '~') . '\z~u', 'literal', $value);
    }

    /** @return array{syntax: string, value: string} */
    public function describe(): array
    {
        return ['syntax' => $this->syntax, 'value' => $this->value];
    }

    public function matches(string $subject): bool
    {
        $result = preg_match($this->expression, $subject);
        if ($result === false) {
            throw new TechnicalError('Pattern matching failed (' . preg_last_error_msg() . ').');
        }

        return $result === 1;
    }
}
