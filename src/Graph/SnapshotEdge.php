<?php

declare(strict_types=1);

namespace ArchUnitPHP\Graph;

use ArchUnitPHP\Common\Error\UserError;
use ArchUnitPHP\Common\Projection\Edge;
use ArchUnitPHP\Common\Projection\Graph;
use JsonSerializable;

final readonly class SnapshotEdge implements JsonSerializable
{
    /** @var non-empty-list<Edge> */
    public array $evidence;

    /** @param list<Edge> $evidence */
    public function __construct(public string $source, public string $target, array $evidence)
    {
        $merged = (new Graph($evidence))->edges;
        if ($merged === []) {
            throw new UserError('Snapshot dependencies must retain original evidence.');
        }
        $this->evidence = $merged;
    }

    /** @return array{source: string, target: string, evidence: list<array<string, mixed>>} */
    public function jsonSerialize(): array
    {
        return [
            'source' => $this->source,
            'target' => $this->target,
            'evidence' => array_map(static fn (Edge $edge): array => [
                'source' => $edge->source,
                'target' => $edge->target,
                'targetKind' => $edge->targetKind->value,
                'references' => $edge->evidenceFacts(),
            ], $this->evidence),
        ];
    }
}
