<?php

declare(strict_types=1);

namespace ArchUnitPHP\Common\Assertion;

use ArchUnitPHP\Common\Error\UserError;
use JsonSerializable;

final readonly class RuleMetadata implements JsonSerializable
{
    public function __construct(public string $id, public ?string $rationale = null)
    {
        if (preg_match('/\A[a-z][a-z0-9]*(?:[.-][a-z0-9]+)*\z/', $id) !== 1) {
            throw new UserError('Rule identifiers use lowercase ASCII words separated by dots or hyphens.');
        }
        if ($rationale !== null) {
            self::validateRationale($rationale);
        }
    }

    /** @internal */
    public static function validateRationale(string $rationale): void
    {
        if (str_contains($rationale, "\0") || preg_match('/\S/u', $rationale) !== 1) {
            throw new UserError('A rule rationale must contain non-whitespace UTF-8 text.');
        }
    }

    public function because(string $rationale): self
    {
        return new self($this->id, $rationale);
    }

    /** @return array{id: string, rationale?: string} */
    public function jsonSerialize(): array
    {
        return $this->rationale === null ? ['id' => $this->id] : ['id' => $this->id, 'rationale' => $this->rationale];
    }
}
