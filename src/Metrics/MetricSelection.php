<?php

declare(strict_types=1);

namespace ArchUnitPHP\Metrics;

use ArchUnitPHP\Common\Extraction\ProjectAnalysis;
use ArchUnitPHP\Common\Extraction\ProjectContext;
use ArchUnitPHP\Common\FluentApi\ExtractionStrictness;
use ArchUnitPHP\Common\Matching\MatchTarget;
use ArchUnitPHP\Common\Matching\Pattern;
use ArchUnitPHP\Common\Matching\PatternSet;
use ArchUnitPHP\Common\Projection\NodeGrouping;
use ArchUnitPHP\Common\Source\ProjectRelativePath;
use Throwable;

final readonly class MetricSelection
{
    private function __construct(
        public ProjectContext $project,
        public MetricScope $scope,
        private PatternSet $selection,
        private ?NodeGrouping $grouping = null,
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

    public function forPackages(): self
    {
        return new self($this->project, MetricScope::Package, $this->selection);
    }

    public function forSlices(NodeGrouping $grouping): self
    {
        return new self($this->project, MetricScope::Slice, $this->selection, $grouping);
    }

    public function withName(Pattern|string ...$patterns): self
    {
        return $this->refine(MatchTarget::MetricName, ...$patterns);
    }

    public function inNamespace(Pattern|string ...$patterns): self
    {
        return $this->refine(MatchTarget::NamespaceName, ...$patterns);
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

    public function except(Pattern|string ...$patterns): self
    {
        return new self(
            $this->project,
            $this->scope,
            $this->selection->except(MatchTarget::MetricName, ...$patterns),
            $this->grouping,
        );
    }

    public function metric(StructuralMetric|CohesionMetric|CouplingMetric $metric): MetricQuery
    {
        if ($metric instanceof CohesionMetric || $metric instanceof CouplingMetric) {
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

    /** @param callable(MetricSubject): mixed $measure Must return a finite number or MetricValue. */
    public function customMetric(MetricDefinition $definition, callable $measure): MetricQuery
    {
        return new MetricQuery(
            $this,
            $definition,
            static function (MetricSubject $subject) use ($definition, $measure): MetricValue {
                try {
                    $value = $measure($subject);
                } catch (Throwable $error) {
                    throw new CustomMetricError(
                        'The custom metric threw an exception.',
                        $definition->id,
                        $subject->scope,
                        $subject->name,
                        $error,
                    );
                }
                if ($value instanceof MetricValue) {
                    return $value;
                }
                if ((!is_int($value) && !is_float($value)) || (is_float($value) && !is_finite($value))) {
                    throw new CustomMetricError(
                        'A custom metric must return a finite number or MetricValue.',
                        $definition->id,
                        $subject->scope,
                        $subject->name,
                    );
                }

                return MetricValue::available($value);
            },
        );
    }

    /**
     * @return list<MetricSubject>
     * @internal
     */
    public function subjects(
        ProjectAnalysis $analysis,
        ExtractionStrictness $strictness = ExtractionStrictness::Strict,
    ): array {
        return array_values(array_filter(
            (new MetricSubjects($analysis, $strictness === ExtractionStrictness::Permissive))
                ->collect($this->scope, $this->grouping),
            fn (MetricSubject $subject): bool => $subject->matches($this->selection),
        ));
    }

    private function refine(MatchTarget $target, Pattern|string ...$patterns): self
    {
        return new self($this->project, $this->scope, $this->selection->with($target, ...$patterns), $this->grouping);
    }
}
