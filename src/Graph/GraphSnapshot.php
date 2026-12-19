<?php

declare(strict_types=1);

namespace ArchUnitPHP\Graph;

use ArchUnitPHP\Common\Error\UserError;
use ArchUnitPHP\Common\Error\TechnicalError;
use ArchUnitPHP\Common\FluentApi\CheckOptions;
use ArchUnitPHP\Common\Matching\Matcher;
use ArchUnitPHP\Common\Matching\MatchTarget;
use ArchUnitPHP\Common\Matching\Pattern;
use ArchUnitPHP\Common\Matching\PatternSet;
use ArchUnitPHP\Common\Reporting\GraphReportData;
use ArchUnitPHP\Common\Reporting\GraphReportSource;
use JsonSerializable;

final readonly class GraphSnapshot implements JsonSerializable, GraphReportSource
{
    /** @var list<SnapshotNode> */
    public array $nodes;
    /** @var list<SnapshotEdge> */
    public array $edges;

    /**
     * @param list<SnapshotNode> $nodes
     * @param list<SnapshotEdge> $edges
     */
    public function __construct(array $nodes, array $edges, public SnapshotMetadata $metadata = new SnapshotMetadata())
    {
        $byId = [];
        foreach ($nodes as $node) {
            if (isset($byId[$node->id])) {
                throw new UserError('Duplicate snapshot node: ' . $node->id);
            }
            $byId[$node->id] = $node;
        }
        ksort($byId, SORT_STRING);
        $this->nodes = array_values($byId);

        $grouped = [];
        foreach ($edges as $edge) {
            if (!isset($byId[$edge->source], $byId[$edge->target])) {
                throw new UserError('Snapshot dependencies must connect existing nodes.');
            }
            $grouped[$edge->source][$edge->target] ??= [];
            foreach ($edge->evidence as $original) {
                $grouped[$edge->source][$edge->target][] = $original;
            }
        }
        ksort($grouped, SORT_STRING);
        $merged = [];
        foreach ($grouped as $source => $byTarget) {
            ksort($byTarget, SORT_STRING);
            foreach ($byTarget as $target => $evidence) {
                $merged[] = new SnapshotEdge($source, $target, $evidence);
            }
        }
        $this->edges = $merged;
    }

    public function focus(Pattern|string ...$patterns): self
    {
        $matches = $this->matching(Matcher::path(...$patterns));
        $selected = $matches;
        foreach ($this->edges as $edge) {
            if (isset($matches[$edge->source]) || isset($matches[$edge->target])) {
                $selected[$edge->source] = $selected[$edge->target] = true;
            }
        }

        return $this->induced($selected);
    }

    public function reachableFrom(Pattern|string ...$patterns): self
    {
        return $this->traverse(Matcher::path(...$patterns), false);
    }

    public function dependentsOf(Pattern|string ...$patterns): self
    {
        return $this->traverse(Matcher::path(...$patterns), true);
    }

    public function excluding(Pattern|string ...$patterns): self
    {
        $selection = PatternSet::all()->excluding(MatchTarget::Path, ...$patterns);
        $selected = [];
        foreach ($this->nodes as $node) {
            if ($selection->matches(static fn (): array => [$node->label, $node->id])) {
                $selected[$node->id] = true;
            }
        }

        return $this->induced($selected);
    }

    public function except(Pattern|string ...$patterns): self
    {
        return $this->excluding(...$patterns);
    }

    public function render(GraphFormat $format): string
    {
        return GraphRenderer::render($this, $format);
    }

    public function export(GraphFormat $format, string $path): void
    {
        $contents = $this->render($format);
        if (@file_put_contents($path, $contents, LOCK_EX) !== strlen($contents)) {
            throw new TechnicalError('Cannot write the graph export to ' . $path . '.');
        }
    }

    /** @return array{metadata: SnapshotMetadata, nodes: list<SnapshotNode>, edges: list<SnapshotEdge>} */
    public function jsonSerialize(): array
    {
        return ['metadata' => $this->metadata, 'nodes' => $this->nodes, 'edges' => $this->edges];
    }

    public function reportData(?CheckOptions $options = null): GraphReportData
    {
        return new GraphReportData(
            $this->metadata->projection->value,
            $this->metadata->folderDepth,
            array_map(static fn (SnapshotNode $node): array => $node->jsonSerialize(), $this->nodes),
            array_map(static fn (SnapshotEdge $edge): array => $edge->jsonSerialize(), $this->edges),
            $this->metadata->diagnostics,
        );
    }

    /** @return array<string, true> */
    private function matching(Matcher $matcher): array
    {
        $matches = [];
        foreach ($this->nodes as $node) {
            if ($matcher->matches($node->label) || $matcher->matches($node->id)) {
                $matches[$node->id] = true;
            }
        }

        return $matches;
    }

    private function traverse(Matcher $matcher, bool $reverse): self
    {
        $seen = $this->matching($matcher);
        $neighbors = [];
        foreach ($this->edges as $edge) {
            if ($reverse) {
                $neighbors[$edge->target][] = $edge->source;
            } else {
                $neighbors[$edge->source][] = $edge->target;
            }
        }
        $queue = array_keys($seen);
        for ($position = 0; $position < count($queue); $position++) {
            foreach ($neighbors[$queue[$position]] ?? [] as $neighbor) {
                if (!isset($seen[$neighbor])) {
                    $seen[$neighbor] = true;
                    $queue[] = $neighbor;
                }
            }
        }

        return $this->induced($seen);
    }

    /** @param array<string, true> $selected */
    private function induced(array $selected): self
    {
        return new self(
            array_values(array_filter(
                $this->nodes,
                static fn (SnapshotNode $node): bool => isset($selected[$node->id]),
            )),
            array_values(array_filter($this->edges, static fn (SnapshotEdge $edge): bool => isset(
                $selected[$edge->source],
                $selected[$edge->target],
            ))),
            $this->metadata,
        );
    }
}
