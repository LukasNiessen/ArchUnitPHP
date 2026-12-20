<?php

declare(strict_types=1);

namespace ArchUnitPHP\Common\Assertion;

use ArchUnitPHP\Common\Source\SourceLocation;
use JsonSerializable;

/** @internal Library-owned assertion result. Consume concrete violation types. */
abstract readonly class Violation implements JsonSerializable
{
    protected function __construct(public RuleMetadata $rule, public ?SourceLocation $location = null)
    {
    }

    abstract public function kind(): string;

    /** @return array<string, mixed> JSON-compatible facts in a stable order. */
    abstract protected function facts(): array;

    /**
     * @return array{
     *     kind: string,
     *     rule: array{id: string, rationale?: string},
     *     location: array{path: string, line: ?int, column: ?int}|null,
     *     facts: array<string, mixed>,
     * }
     */
    final public function jsonSerialize(): array
    {
        return [
            'kind' => $this->kind(),
            'rule' => $this->rule->jsonSerialize(),
            'location' => $this->location?->jsonSerialize(),
            'facts' => $this->facts(),
        ];
    }

    final public function equals(self $other): bool
    {
        return $this->jsonSerialize() === $other->jsonSerialize();
    }

    final public function compare(self $other): int
    {
        return strcmp($this->rule->id, $other->rule->id)
            ?: strcmp($this->rule->rationale ?? '', $other->rule->rationale ?? '')
            ?: strcmp($this->location->path ?? '', $other->location->path ?? '')
            ?: (($this->location->line ?? 0) <=> ($other->location->line ?? 0))
            ?: (($this->location->column ?? 0) <=> ($other->location->column ?? 0))
            ?: strcmp($this->kind(), $other->kind())
            ?: strcmp(
                json_encode($this->facts(), JSON_THROW_ON_ERROR),
                json_encode($other->facts(), JSON_THROW_ON_ERROR),
            );
    }
}
