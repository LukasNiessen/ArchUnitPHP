<?php

declare(strict_types=1);

namespace ArchUnitPHP\Metrics;

use ArchUnitPHP\Common\Error\AnalysisDiagnostic;
use ArchUnitPHP\Common\Error\UserError;
use ArchUnitPHP\Common\Matching\MatchTarget;
use ArchUnitPHP\Common\Matching\PatternSet;
use ArchUnitPHP\Common\Projection\Edge;
use ArchUnitPHP\Common\Source\ProjectRelativePath;

final readonly class MetricSubject
{
    /**
     * @param list<string> $files
     * @param list<string> $namespaces
     * @param array<string, int> $counts
     * @param list<AnalysisDiagnostic> $diagnostics
     * @param array<string, string> $sourceContents
     * @param list<Edge> $dependencies
     * @param list<string> $packages
     * @internal
     */
    public function __construct(
        public MetricScope $scope,
        public string $name,
        public array $files,
        public array $namespaces,
        public array $counts,
        public array $diagnostics,
        public ?string $unavailableReason = null,
        public ?CohesionInput $cohesion = null,
        public ?CouplingInput $coupling = null,
        public array $sourceContents = [],
        public array $dependencies = [],
        public array $packages = [],
    ) {
        foreach (StructuralMetric::cases() as $metric) {
            if (!isset($counts[$metric->value]) || $counts[$metric->value] < 0) {
                throw new UserError('Missing or invalid structural count ' . $metric->value . '.');
            }
        }
    }

    public function count(StructuralMetric $metric): int
    {
        return $this->counts[$metric->value];
    }

    public function sourceText(string $path): string
    {
        $file = (new ProjectRelativePath($path))->value;

        return $this->sourceContents[$file] ?? throw new UserError('File is outside the metric subject: ' . $file);
    }

    /** @internal */
    public function matches(PatternSet $selection): bool
    {
        return $selection->matches(fn (MatchTarget $target): string|array => match ($target) {
            MatchTarget::MetricName => $this->name,
            MatchTarget::NamespaceName => $this->namespaces,
            default => $this->files,
        });
    }
}
