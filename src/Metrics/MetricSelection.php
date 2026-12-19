<?php

declare(strict_types=1);

namespace ArchUnitPHP\Metrics;

use ArchUnitPHP\Common\Extraction\ProjectAnalysis;
use ArchUnitPHP\Common\Extraction\ProjectContext;
use ArchUnitPHP\Common\Matching\MatchTarget;
use ArchUnitPHP\Common\Matching\Pattern;
use ArchUnitPHP\Common\Matching\PatternSet;
use ArchUnitPHP\Common\Source\ProjectRelativePath;

final readonly class MetricSelection
{
    private function __construct(
        public ProjectContext $project,
        public MetricScope $scope,
        private PatternSet $selection,
    ) {
    }

    /** @internal */
    public static function forContext(ProjectContext $project): self
    {
        return new self($project, MetricScope::Project, PatternSet::all());
    }

    public function forProject(): self
    {
        return new self($this->project, MetricScope::Project, $this->selection);
    }

    public function forFiles(): self
    {
        return new self($this->project, MetricScope::File, $this->selection);
    }

    public function forNamespaces(): self
    {
        return new self($this->project, MetricScope::NamespaceNode, $this->selection);
    }

    public function forTypes(): self
    {
        return new self($this->project, MetricScope::Type, $this->selection);
    }

    public function withName(Pattern|string ...$patterns): self
    {
        return $this->refine(MatchTarget::MetricName, ...$patterns);
    }

    public function inNamespace(Pattern|string ...$patterns): self
    {
        return $this->refine(MatchTarget::Namespace, ...$patterns);
    }

    public function inFile(string ...$paths): self
    {
        $patterns = [];
        foreach ($paths as $path) {
            $patterns[] = Pattern::literal((new ProjectRelativePath($path))->value);
        }

        return $this->refine(MatchTarget::Path, ...$patterns);
    }

    public function inFolder(Pattern|string ...$patterns): self
    {
        return $this->refine(MatchTarget::Folder, ...$patterns);
    }

    public function inPath(Pattern|string ...$patterns): self
    {
        return $this->refine(MatchTarget::Path, ...$patterns);
    }

    public function metric(StructuralMetric|CohesionMetric $metric): MetricQuery
    {
        if ($metric instanceof CohesionMetric) {
            return new MetricQuery($this, $metric->definition(), $metric->measure(...));
        }

        return new MetricQuery(
            $this,
            $metric->definition(),
            static fn (MetricSubject $subject): MetricValue => $subject->unavailableReason === null
                ? MetricValue::available($subject->count($metric))
                : MetricValue::unavailable($subject->unavailableReason),
        );
    }

    /**
     * @return list<MetricSubject>
     * @internal
     */
    public function subjects(ProjectAnalysis $analysis): array
    {
        return array_values(array_filter(
            (new MetricSubjects($analysis))->collect($this->scope),
            fn (MetricSubject $subject): bool => $subject->matches($this->selection),
        ));
    }

    private function refine(MatchTarget $target, Pattern|string ...$patterns): self
    {
        return new self($this->project, $this->scope, $this->selection->with($target, ...$patterns));
    }
}
