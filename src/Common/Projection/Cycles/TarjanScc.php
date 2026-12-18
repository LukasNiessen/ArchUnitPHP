<?php

declare(strict_types=1);

namespace ArchUnitPHP\Common\Projection\Cycles;

use LogicException;

/** @internal Iterative Tarjan search of an induced suffix of a sorted graph. */
final class TarjanScc
{
    private int $nextIndex = 0;
    /** @var array<int, int> */
    private array $index = [];
    /** @var array<int, int> */
    private array $low = [];
    /** @var list<int> */
    private array $stack = [];
    /** @var array<int, true> */
    private array $onStack = [];
    /** @var list<non-empty-list<int>> */
    private array $components = [];

    /** @param list<list<int>> $adjacency */
    private function __construct(private readonly array $adjacency, private readonly int $minimum)
    {
    }

    /**
     * @param list<list<int>> $adjacency
     * @return list<non-empty-list<int>>
     */
    public static function find(array $adjacency, int $minimum = 0): array
    {
        return (new self($adjacency, $minimum))->run();
    }

    /** @return list<non-empty-list<int>> */
    private function run(): array
    {
        for ($root = $this->minimum, $count = count($this->adjacency); $root < $count; $root++) {
            if (!isset($this->index[$root])) {
                $this->visit($root);
            }
        }

        usort($this->components, static fn (array $a, array $b): int => $a[0] <=> $b[0]);

        return $this->components;
    }

    private function visit(int $root): void
    {
        $this->enter($root);
        $frames = [[$root, 0]];
        while ($frames !== []) {
            $frame = count($frames) - 1;
            [$node, $offset] = $frames[$frame];
            $target = $this->adjacency[$node][$offset] ?? null;
            if ($target === null) {
                array_pop($frames);
                $this->finish($node);
                if ($frames !== []) {
                    $parent = $frames[count($frames) - 1][0];
                    $this->low[$parent] = min($this->low[$parent], $this->low[$node]);
                }
                continue;
            }

            $frames[$frame][1]++;
            if ($target < $this->minimum) {
                continue;
            }
            if (!isset($this->index[$target])) {
                $this->enter($target);
                $frames[] = [$target, 0];
            } elseif (isset($this->onStack[$target])) {
                $this->low[$node] = min($this->low[$node], $this->index[$target]);
            }
        }
    }

    private function enter(int $node): void
    {
        $this->index[$node] = $this->nextIndex;
        $this->low[$node] = $this->nextIndex++;
        $this->stack[] = $node;
        $this->onStack[$node] = true;
    }

    private function finish(int $node): void
    {
        if ($this->low[$node] !== $this->index[$node]) {
            return;
        }

        $component = [];
        do {
            $member = array_pop($this->stack) ?? throw new LogicException('Invalid Tarjan search stack.');
            unset($this->onStack[$member]);
            $component[] = $member;
        } while ($member !== $node);
        sort($component, SORT_NUMERIC);
        $this->components[] = $component;
    }
}
