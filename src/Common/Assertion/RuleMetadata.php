<?php

declare(strict_types=1);

namespace ArchUnitPHP\Common\Assertion;

use ArchUnitPHP\Common\Error\UserError;
use JsonSerializable;

final readonly class RuleMetadata implements JsonSerializable
{
    public function __construct(public string $id)
    {
        if (preg_match('/\A[a-z][a-z0-9]*(?:[.-][a-z0-9]+)*\z/', $id) !== 1) {
            throw new UserError('Rule identifiers use lowercase ASCII words separated by dots or hyphens.');
        }
    }

    /** @return array{id: string} */
    public function jsonSerialize(): array
    {
        return ['id' => $this->id];
    }
}
