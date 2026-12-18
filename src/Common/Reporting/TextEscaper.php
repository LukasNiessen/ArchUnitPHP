<?php

declare(strict_types=1);

namespace ArchUnitPHP\Common\Reporting;

use ArchUnitPHP\Common\Error\TechnicalError;

/** @internal Escaping primitives for report formats. */
final class TextEscaper
{
    public static function visible(string $value): string
    {
        return preg_replace_callback(
            '/[\p{Cc}\p{Cf}]/u',
            static fn (array $match): string => substr(json_encode($match[0], JSON_THROW_ON_ERROR), 1, -1),
            $value,
        ) ?? throw new TechnicalError('Cannot represent report text as UTF-8.');
    }

    public static function quoted(string $value): string
    {
        return json_encode(
            self::visible($value),
            JSON_THROW_ON_ERROR | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES,
        );
    }

    public static function mermaid(string $value): string
    {
        return preg_replace_callback(
            '/[\x21-\x2c\x3a-\x40\x5b-\x5e\x60\x7b-\x7e]/',
            static fn (array $match): string => '#' . ord($match[0]) . ';',
            self::visible($value),
        ) ?? throw new TechnicalError('Cannot escape Mermaid report text.');
    }

    public static function html(string $value): string
    {
        return htmlspecialchars($value, ENT_QUOTES | ENT_SUBSTITUTE | ENT_HTML5, 'UTF-8');
    }

    public static function csv(string $value): string
    {
        $value = self::visible($value);
        if (preg_match('/\A\s*[=+\-@]/u', $value) === 1) {
            $value = "'" . $value;
        }

        return '"' . str_replace('"', '""', $value) . '"';
    }
}
