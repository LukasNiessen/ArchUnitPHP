<?php

declare(strict_types=1);

namespace ArchUnitPHP\Slices;

use ArchUnitPHP\Common\Error\TechnicalError;
use ArchUnitPHP\Common\Error\UserError;
use ArchUnitPHP\Common\Projection\NamespaceIndex;
use ArchUnitPHP\Common\Projection\GroupingSource;
use ArchUnitPHP\Common\Projection\NodeGrouping;
use ArchUnitPHP\Common\Source\ProjectRelativePath;
use Closure;

final readonly class SliceMapping implements NodeGrouping
{
    /** @param Closure(string): ?string $map */
    private function __construct(public SliceSource $source, private Closure $map)
    {
    }

    public static function byFolder(string $base = '', int $depth = 1): self
    {
        self::requireDepth($depth);
        $base = $base === '' ? '' : (new ProjectRelativePath($base))->value;

        return new self(SliceSource::FilePath, static function (string $file) use ($base, $depth): ?string {
            $separator = strrpos($file, '/');
            $folder = $separator === false ? '' : substr($file, 0, $separator);
            $relative = self::relative($folder, $base);

            return self::prefix($relative, $depth);
        });
    }

    public static function byNamespace(string $base = '', int $depth = 1): self
    {
        self::requireDepth($depth);
        $base = trim(str_replace('\\', '/', $base), '/');
        if (str_contains($base, "\0") || preg_match('//u', $base) !== 1) {
            throw new UserError('A namespace slice base must be valid UTF-8.');
        }

        return new self(SliceSource::NamespaceName, static function (string $namespace) use ($base, $depth): ?string {
            if ($namespace === NamespaceIndex::GLOBAL) {
                return $base === '' || $base === NamespaceIndex::GLOBAL ? NamespaceIndex::GLOBAL : null;
            }
            $relative = self::relative(str_replace('\\', '/', $namespace), $base, true);

            return self::prefix($relative, $depth);
        });
    }

    public static function byRegex(
        string $expression,
        int|string $capture = 1,
        SliceSource $source = SliceSource::FilePath,
    ): self {
        if (@preg_match($expression, '') === false || $capture === '' || (is_int($capture) && $capture < 0)) {
            throw new UserError('A regex slice needs valid PCRE and a non-negative or named capture.');
        }

        return new self($source, static function (string $value) use ($expression, $capture): ?string {
            $result = preg_match($expression, str_replace('\\', '/', $value), $matches, PREG_UNMATCHED_AS_NULL);
            if ($result === false) {
                throw new TechnicalError('Slice regex matching failed (' . preg_last_error_msg() . ').');
            }
            if ($result === 0) {
                return null;
            }
            $label = $matches[$capture] ?? null;
            if ($label === null || $label === '' || str_contains($label, "\0") || preg_match('//u', $label) !== 1) {
                throw new UserError('A matching slice regex must yield a non-empty UTF-8 capture.');
            }

            return $label;
        });
    }

    public function label(string $value): ?string
    {
        return ($this->map)($value);
    }

    public function sourceKind(): GroupingSource
    {
        return $this->source === SliceSource::FilePath ? GroupingSource::FilePath : GroupingSource::NamespaceName;
    }

    private static function requireDepth(int $depth): void
    {
        if ($depth < 1) {
            throw new UserError('Slice depth must be positive.');
        }
    }

    private static function relative(string $subject, string $base, bool $caseInsensitive = false): ?string
    {
        if ($base === '') {
            return $subject;
        }
        $compareSubject = $caseInsensitive ? strtolower($subject) : $subject;
        $compareBase = $caseInsensitive ? strtolower($base) : $base;
        if ($compareSubject === $compareBase) {
            return '';
        }

        return str_starts_with($compareSubject, $compareBase . '/') ? substr($subject, strlen($base) + 1) : null;
    }

    private static function prefix(?string $relative, int $depth): ?string
    {
        if ($relative === null) {
            return null;
        }

        return $relative === '' ? '.' : implode('/', array_slice(explode('/', $relative), 0, $depth));
    }
}
