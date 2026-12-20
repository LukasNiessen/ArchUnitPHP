<?php

declare(strict_types=1);

namespace ArchUnitPHP\Graph;

use ArchUnitPHP\Common\Extraction\ProjectContext;
use ArchUnitPHP\Common\FluentApi\CheckOptions;
use ArchUnitPHP\Common\Logging\CheckLog;
use ArchUnitPHP\Common\Logging\LogEvent;
use ArchUnitPHP\Common\Matching\Pattern;
use ArchUnitPHP\Common\Reporting\GraphReportData;
use ArchUnitPHP\Common\Reporting\GraphReportSource;
use Closure;

final readonly class GraphQuery implements GraphReportSource
{
    /** @param list<Closure(GraphSnapshot): GraphSnapshot> $queries */
    private function __construct(
        private ProjectContext $project,
        private SnapshotMetadata $projection,
        private array $queries,
    ) {
    }

    /** @internal */
    public static function forProject(ProjectContext $project): self
    {
        return new self($project, new SnapshotMetadata(), []);
    }

    public function collapseToFolders(?int $depth = null): self
    {
        return new self($this->project, new SnapshotMetadata(SnapshotProjection::Folders, $depth), $this->queries);
    }

    public function collapseToNamespaces(): self
    {
        return new self($this->project, new SnapshotMetadata(SnapshotProjection::Namespaces), $this->queries);
    }

    public function collapseToPackages(): self
    {
        return new self($this->project, new SnapshotMetadata(SnapshotProjection::Packages), $this->queries);
    }

    public function focus(Pattern|string ...$patterns): self
    {
        return $this->withQuery(static fn (GraphSnapshot $graph): GraphSnapshot => $graph->focus(...$patterns));
    }

    public function reachableFrom(Pattern|string ...$patterns): self
    {
        return $this->withQuery(static fn (GraphSnapshot $graph): GraphSnapshot => $graph->reachableFrom(...$patterns));
    }

    public function dependentsOf(Pattern|string ...$patterns): self
    {
        return $this->withQuery(static fn (GraphSnapshot $graph): GraphSnapshot => $graph->dependentsOf(...$patterns));
    }

    public function excluding(Pattern|string ...$patterns): self
    {
        return $this->withQuery(static fn (GraphSnapshot $graph): GraphSnapshot => $graph->excluding(...$patterns));
    }

    public function except(Pattern|string ...$patterns): self
    {
        return $this->excluding(...$patterns);
    }

    public function snapshot(?CheckOptions $options = null): GraphSnapshot
    {
        return CheckLog::run($options, 'graph.snapshot', $this->evaluate(...));
    }

    private function evaluate(CheckOptions $options): GraphSnapshot
    {
        $analysis = $this->project->analyze($options);
        CheckLog::write($options, LogEvent::ProjectionStarted, ['scope' => $this->projection->projection->value]);
        $metadata = new SnapshotMetadata(
            $this->projection->projection,
            $this->projection->folderDepth,
            $analysis->diagnostics,
        );
        $snapshot = SnapshotProjector::project($analysis, $metadata);
        foreach ($this->queries as $query) {
            $snapshot = $query($snapshot);
        }
        CheckLog::write($options, LogEvent::ProjectionCompleted, [
            'scope' => $this->projection->projection->value,
            'nodes' => count($snapshot->nodes), 'edges' => count($snapshot->edges),
        ]);

        return $snapshot;
    }

    public function render(GraphFormat $format, ?CheckOptions $options = null): string
    {
        return $this->snapshot($options)->render($format);
    }

    public function export(GraphFormat $format, string $path, ?CheckOptions $options = null): void
    {
        $this->snapshot($options)->export($format, $path);
    }

    public function reportData(?CheckOptions $options = null): GraphReportData
    {
        return $this->snapshot($options)->reportData();
    }

    /** @param Closure(GraphSnapshot): GraphSnapshot $operation */
    private function withQuery(Closure $operation): self
    {
        return new self($this->project, $this->projection, [...$this->queries, $operation]);
    }
}
