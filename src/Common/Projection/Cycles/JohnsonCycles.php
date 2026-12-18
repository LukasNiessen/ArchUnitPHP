<?php

declare(strict_types=1);

namespace ArchUnitPHP\Common\Projection\Cycles;

use ArchUnitPHP\Common\Projection\CycleResult;

/** @internal Johnson enumeration of simple directed cycles using Tarjan components. */
final class JohnsonCycles
{
    /** @var list<list<int>> */
    private array $cycles = [];
    private bool $truncated = false;
    /** @var list<int> */
    private array $path = [];
    /** @var array<int, true> */
    private array $allowed = [];
    /** @var array<int, true> */
    private array $blocked = [];
    /** @var array<int, array<int, true>> */
    private array $blockedBy = [];

    private function __construct(private readonly DirectedGraph $graph, private readonly int $limit)
    {
    }

    public static function enumerate(DirectedGraph $graph, int $limit): CycleResult
    {
        return (new self($graph, $limit))->run();
    }

    private function run(): CycleResult
    {
        $minimum = 0;
        while ($minimum < count($this->graph->labels) && !$this->truncated) {
            $component = $this->nextCyclicComponent($minimum);
            if ($component === null) {
                break;
            }

            $start = $component[0];
            $this->allowed = array_fill_keys($component, true);
            $this->blocked = [];
            $this->blockedBy = [];
            $this->path = [];
            $this->circuit($start, $start);
            $minimum = $start + 1;
        }

        $cycles = [];
        foreach ($this->cycles as $cycle) {
            $cycles[] = array_map(fn (int $node): string => $this->graph->labels[$node], $cycle);
        }

        return new CycleResult($cycles, $this->truncated);
    }

    /** @return non-empty-list<int>|null */
    private function nextCyclicComponent(int $minimum): ?array
    {
        foreach (TarjanScc::find($this->graph->adjacency, $minimum) as $component) {
            if (count($component) > 1 || in_array($component[0], $this->graph->adjacency[$component[0]], true)) {
                return $component;
            }
        }

        return null;
    }

    private function circuit(int $node, int $start): bool
    {
        $this->path[] = $node;
        $this->blocked[$node] = true;
        $found = false;

        foreach ($this->neighbors($node) as $target) {
            if ($target === $start) {
                if (count($this->cycles) === $this->limit) {
                    $this->truncated = true;
                    break;
                }
                $this->cycles[] = [...$this->path, $start];
                $found = true;
            } elseif (!isset($this->blocked[$target]) && $this->circuit($target, $start)) {
                $found = true;
            }
            if ($this->truncated) {
                break;
            }
        }

        if (!$this->truncated) {
            if ($found) {
                $this->unblock($node);
            } else {
                foreach ($this->neighbors($node) as $target) {
                    $this->blockedBy[$target][$node] = true;
                }
            }
        }
        array_pop($this->path);

        return $found;
    }

    private function unblock(int $node): void
    {
        unset($this->blocked[$node]);
        $dependent = $this->blockedBy[$node] ?? [];
        unset($this->blockedBy[$node]);
        foreach (array_keys($dependent) as $other) {
            if (isset($this->blocked[$other])) {
                $this->unblock($other);
            }
        }
    }

    /** @return list<int> */
    private function neighbors(int $node): array
    {
        return array_values(array_filter(
            $this->graph->adjacency[$node],
            fn (int $target): bool => isset($this->allowed[$target]),
        ));
    }
}
