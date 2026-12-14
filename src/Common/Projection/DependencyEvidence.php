<?php

declare(strict_types=1);

namespace ArchUnitPHP\Common\Projection;

use InvalidArgumentException;

final readonly class DependencyEvidence
{
    public function __construct(
        public ImportKind $kind,
        public ?int $line = null,
        public ?string $symbol = null,
    ) {
        if ($line !== null && $line < 1) {
            throw new InvalidArgumentException('A source line must be positive.');
        }

        if ($symbol !== null && ($symbol === '' || str_contains($symbol, "\0") || preg_match('//u', $symbol) !== 1)) {
            throw new InvalidArgumentException('Evidence symbols must be non-empty UTF-8 strings.');
        }
    }

    public function compare(self $other): int
    {
        return strcmp($this->kind->value, $other->kind->value)
            ?: (($this->line ?? 0) <=> ($other->line ?? 0))
            ?: strcmp($this->symbol ?? '', $other->symbol ?? '');
    }
}
