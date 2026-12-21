<?php

declare(strict_types=1);

namespace ArchUnitPHP\Common\Matching;

enum MatchTarget
{
    case FileName;
    case Folder;
    case Path;
    case NamespaceName;
    case TypeName;
    case TypeKind;
    case Attribute;
    case ExtendedType;
    case ImplementedType;
    case SliceName;
    case MetricName;

    public function compile(Pattern|string $pattern): Pattern
    {
        if ($pattern instanceof Pattern) {
            return $pattern;
        }

        return Pattern::glob($this->isPhpName() ? self::normalizePhpName($pattern) : $pattern);
    }

    public function subject(string $value): string
    {
        if ($this->isPhpName()) {
            return self::normalizePhpName($value);
        }

        $path = str_replace('\\', '/', $value);
        $separator = strrpos($path, '/');

        return match ($this) {
            self::FileName => $separator === false ? $path : substr($path, $separator + 1),
            self::Folder => $separator === false ? '' : substr($path, 0, $separator),
            default => $path,
        };
    }

    private function isPhpName(): bool
    {
        return in_array($this, [
            self::NamespaceName, self::TypeName, self::Attribute, self::ExtendedType, self::ImplementedType,
            self::MetricName,
        ], true);
    }

    private static function normalizePhpName(string $value): string
    {
        return str_replace('\\', '/', ltrim($value, '\\'));
    }
}
