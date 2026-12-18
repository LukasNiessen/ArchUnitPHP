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
        public ?string $sourceType = null,
        public ?string $targetType = null,
    ) {
        if ($line !== null && $line < 1) {
            throw new InvalidArgumentException('A source line must be positive.');
        }

        foreach ([$symbol, $sourceType, $targetType] as $name) {
            if ($name !== null && ($name === '' || str_contains($name, "\0") || preg_match('//u', $name) !== 1)) {
                throw new InvalidArgumentException('Evidence symbols must be non-empty UTF-8 strings.');
            }
        }
    }

    public function compare(self $other): int
    {
        return strcmp($this->kind->value, $other->kind->value)
            ?: (($this->line ?? 0) <=> ($other->line ?? 0))
            ?: strcmp($this->symbol ?? '', $other->symbol ?? '')
            ?: strcmp($this->sourceType ?? '', $other->sourceType ?? '')
            ?: strcmp($this->targetType ?? '', $other->targetType ?? '');
    }
}
