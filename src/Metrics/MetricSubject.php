<?php

declare(strict_types=1);

namespace ArchUnitPHP\Metrics;

use ArchUnitPHP\Common\Error\AnalysisDiagnostic;
use ArchUnitPHP\Common\Error\UserError;
use ArchUnitPHP\Common\Matching\MatchTarget;
use ArchUnitPHP\Common\Matching\PatternSet;

final readonly class MetricSubject
{
    /**
     * @param list<string> $files
     * @param list<string> $namespaces
     * @param array<string, int> $counts
     * @param list<AnalysisDiagnostic> $diagnostics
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

    /** @internal */
    public function matches(PatternSet $selection): bool
    {
        return $selection->matches(fn (MatchTarget $target): string|array => match ($target) {
            MatchTarget::MetricName => $this->name,
            MatchTarget::Namespace => $this->namespaces,
            default => $this->files,
        });
    }
}
