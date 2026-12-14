<?php

declare(strict_types=1);

namespace ArchUnitPHP\Common\Source;

use ArchUnitPHP\Common\Error\SourceError;
use ArchUnitPHP\Common\Matching\Matcher;

/** @internal */
final class ComposerPath
{
    public static function normalize(string $value): ?string
    {
        $path = str_replace('\\', '/', $value);
        if (
            str_starts_with($path, '/') || preg_match('/\A[A-Za-z]:/', $path) === 1
            || str_contains($path, "\0") || preg_match('//u', $path) !== 1
        ) {
            return null;
        }

        $segments = explode('/', $path);
        if (in_array('..', $segments, true)) {
            return null;
        }

        return implode('/', array_filter(
            $segments,
            static fn (string $segment): bool => $segment !== '' && $segment !== '.',
        ));
    }

    public static function configured(string $value): string
    {
        return self::normalize($value)
            ?? throw new SourceError('A Composer source path escapes the project root.', 'composer.json');
    }

    public static function treeMatcher(string $path): Matcher
    {
        return Matcher::path($path === '' ? '**' : str_replace('?', '\\?', $path) . '/**');
    }

    public static function literalPrefix(string $glob): string
    {
        $prefix = strstr($glob, '*', true);
        if ($prefix === false) {
            return $glob;
        }

        $separator = strrpos($prefix, '/');

        return $separator === false ? '' : substr($prefix, 0, $separator);
    }
}
