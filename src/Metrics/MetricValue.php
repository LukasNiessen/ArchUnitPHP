<?php

declare(strict_types=1);

namespace ArchUnitPHP\Metrics;

use ArchUnitPHP\Common\Error\UserError;

final readonly class MetricValue
{
    private function __construct(public int|float|null $value, public ?string $reason)
    {
    }

    public static function available(int|float $value): self
    {
        if (is_float($value) && !is_finite($value)) {
            throw new UserError('A metric value must be finite. Use unavailable() for undefined results.');
        }

        return new self($value, null);
    }

    public static function unavailable(string $reason): self
    {
        if (trim($reason) === '' || str_contains($reason, "\0") || preg_match('//u', $reason) !== 1) {
            throw new UserError('An unavailable metric needs a non-empty UTF-8 explanation.');
        }

        return new self(null, $reason);
    }

    public function isAvailable(): bool
    {
        return $this->value !== null;
    }
}
