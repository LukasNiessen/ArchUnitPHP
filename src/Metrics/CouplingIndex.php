<?php

declare(strict_types=1);

namespace ArchUnitPHP\Metrics;

use ArchUnitPHP\Common\Error\AnalysisDiagnostic;
use ArchUnitPHP\Common\Projection\ProjectedEdge;
use ArchUnitPHP\Common\Projection\ProjectedGraph;
use ArchUnitPHP\Common\Projection\ProjectedNode;

/** @internal Computes graph degree inputs with conservative incomplete-dependency tracking. */
final readonly class CouplingIndex
{
    /** @var array<string, ProjectedNode> */
    private array $nodes;
    private bool $incomingComplete;

    /**
     * @param list<string> $files
     * @param array<string, list<AnalysisDiagnostic>> $diagnostics
     */
    public function __construct(
        ProjectedGraph $graph,
        array $files,
        private array $diagnostics,
        private bool $allowPartial,
        private bool $discoveryComplete = true,
    ) {
        $nodes = [];
        foreach ($graph->nodes as $node) {
            $nodes["\0" . $node->label] = $node;
        }
        $this->nodes = $nodes;
        $this->incomingComplete = $this->complete($files);
    }

    /** @param list<string> $files */
    public function input(string $label, array $files): CouplingInput
    {
        $node = $this->nodes["\0" . $label] ?? null;

        return new CouplingInput(
            array_map(static fn (ProjectedEdge $edge): string => $edge->sourceLabel, $node->incoming ?? []),
            array_map(static fn (ProjectedEdge $edge): string => $edge->targetLabel, $node->outgoing ?? []),
            $this->incomingComplete,
            $this->complete($files),
            $this->allowPartial,
        );
    }

    /** @param list<string> $files */
    private function complete(array $files): bool
    {
        if (!$this->discoveryComplete) {
            return false;
        }
        foreach ($files as $file) {
            if (($this->diagnostics[$file] ?? []) !== []) {
                return false;
            }
        }

        return true;
    }
}
