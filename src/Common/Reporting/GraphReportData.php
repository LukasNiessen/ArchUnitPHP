<?php

declare(strict_types=1);

namespace ArchUnitPHP\Common\Reporting;

use ArchUnitPHP\Common\Error\AnalysisDiagnostic;
use JsonSerializable;

final readonly class GraphReportData implements JsonSerializable
{
    /**
     * @param list<array{id: string, label: string, kind: string, files: list<string>}> $nodes
     * @param list<array{source: string, target: string, evidence: list<array<string, mixed>>}> $edges
     * @param list<AnalysisDiagnostic> $diagnostics
     */
    public function __construct(
        public string $projection,
        public ?int $folderDepth,
        public array $nodes,
        public array $edges,
        public array $diagnostics,
    ) {
    }

    /** @return array<string, mixed> */
    public function jsonSerialize(): array
    {
        return [
            'projection' => $this->projection,
            'folderDepth' => $this->folderDepth,
            'nodes' => $this->nodes,
            'edges' => $this->edges,
            'diagnostics' => $this->diagnostics,
        ];
    }
}
