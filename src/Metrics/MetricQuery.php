<?php

declare(strict_types=1);

namespace ArchUnitPHP\Metrics;

use ArchUnitPHP\Common\FluentApi\CheckOptions;
use Closure;

final readonly class MetricQuery
{
    /**
     * @param Closure(MetricSubject): MetricValue $measure
     * @internal
     */
    public function __construct(
        private MetricSelection $selection,
        public MetricDefinition $definition,
        private Closure $measure,
    ) {
    }

    /** @return list<MetricResult> */
    public function results(?CheckOptions $options = null): array
    {
        $options ??= new CheckOptions();
        $analysis = $this->selection->project->analyze($options);
        $results = [];
        foreach ($this->selection->subjects($analysis, $options->strictness) as $subject) {
            $results[] = new MetricResult($this->definition, $subject, ($this->measure)($subject));
        }

        return $results;
    }
}
