<?php

declare(strict_types=1);

namespace ArchUnitPHP\Slices;

use ArchUnitPHP\Common\Error\TechnicalError;
use ArchUnitPHP\Common\Error\UserError;

/** @internal Encodes punctuation as PlantUML Unicode text tokens. */
final class PlantUmlLabel
{
    public static function encode(string $label): string
    {
        return preg_replace_callback(
            '/[^\p{L}\p{N} .]/u',
            static fn (array $match): string => sprintf('<U+%04X>', self::codePoint($match[0])),
            $label,
        ) ?? throw new TechnicalError('Cannot encode PlantUML component label.');
    }

    public static function decode(string $label): string
    {
        if (preg_match('/\A(?:[\p{L}\p{N} .]|<U\+[0-9a-fA-F]{4,6}>)+\z/u', $label) !== 1) {
            throw new UserError('PlantUML labels must use plain text and supported Unicode tokens.');
        }

        return preg_replace_callback(
            '/<U\+([0-9a-fA-F]{4,6})>/',
            static function (array $match): string {
                $point = (int) hexdec($match[1]);
                if ($point === 0 || $point > 0x10ffff || ($point >= 0xd800 && $point <= 0xdfff)) {
                    throw new UserError('PlantUML label contains an invalid Unicode code point.');
                }
                if ($point <= 0xffff) {
                    $encoded = sprintf('"\\u%04x"', $point);
                } else {
                    $offset = $point - 0x10000;
                    $encoded = sprintf('"\\u%04x\\u%04x"', 0xd800 + ($offset >> 10), 0xdc00 + ($offset & 0x3ff));
                }
                $character = json_decode($encoded, flags: JSON_THROW_ON_ERROR);
                if (!is_string($character)) {
                    throw new TechnicalError('Cannot decode PlantUML Unicode token.');
                }

                return $character;
            },
            $label,
        ) ?? throw new TechnicalError('Cannot decode PlantUML component label.');
    }

    private static function codePoint(string $character): int
    {
        $first = ord($character[0]);
        $length = strlen($character);
        $code = match ($length) {
            1 => $first,
            2 => $first & 0x1f,
            3 => $first & 0x0f,
            default => $first & 0x07,
        };
        for ($offset = 1; $offset < $length; $offset++) {
            $code = ($code << 6) | (ord($character[$offset]) & 0x3f);
        }

        return $code;
    }
}
