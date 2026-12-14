<?php

declare(strict_types=1);

namespace ArchUnitPHP\Common\Projection;

use ArrayIterator;
use Countable;
use IteratorAggregate;

/** @implements IteratorAggregate<int, Edge> */
final readonly class Graph implements Countable, IteratorAggregate
{
    /** @var list<Edge> */
    public array $edges;

    /** @param iterable<Edge> $edges */
    public function __construct(iterable $edges = [])
    {
        $byIdentity = [];
        $parallelEvidence = [];
        foreach ($edges as $edge) {
            $key = $edge->identity();
            if (!isset($byIdentity[$key])) {
                $byIdentity[$key] = $edge;
                continue;
            }

            $parallelEvidence[$key] ??= $byIdentity[$key]->evidence;
            foreach ($edge->evidence as $item) {
                $parallelEvidence[$key][] = $item;
            }
        }

        foreach ($parallelEvidence as $key => $evidence) {
            $edge = $byIdentity[$key];
            $byIdentity[$key] = new Edge($edge->source, $edge->target, $edge->targetKind, $evidence);
        }

        ksort($byIdentity, SORT_STRING);
        $this->edges = array_values($byIdentity);
    }

    /** @return ArrayIterator<int, Edge> */
    public function getIterator(): ArrayIterator
    {
        return new ArrayIterator($this->edges);
    }

    public function count(): int
    {
        return count($this->edges);
    }

    public function equals(self $other): bool
    {
        if ($this->count() !== $other->count()) {
            return false;
        }

        foreach ($this->edges as $index => $edge) {
            if (!$edge->equals($other->edges[$index])) {
                return false;
            }
        }

        return true;
    }
}
