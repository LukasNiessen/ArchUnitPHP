<?php

declare(strict_types=1);

namespace ArchUnitPHP\Metrics;

use ArchUnitPHP\Common\FluentApi\CheckOptions;
use ArchUnitPHP\Common\FluentApi\RuleMood;
use ArchUnitPHP\Common\Logging\CheckLog;
use ArchUnitPHP\Common\Logging\LogEvent;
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
        return CheckLog::run($options, 'metrics.' . $this->definition->id, $this->evaluate(...));
    }

    /**
     * @return list<MetricResult>
     * @internal Used inside the threshold's logged operation.
     */
    public function evaluate(CheckOptions $options): array
    {
        $analysis = $this->selection->project->analyze($options);
        CheckLog::write($options, LogEvent::ProjectionStarted, ['scope' => $this->selection->scope->value]);
        $subjects = $this->selection->subjects($analysis, $options->strictness);
        CheckLog::write($options, LogEvent::ProjectionCompleted, [
            'scope' => $this->selection->scope->value, 'nodes' => count($subjects),
        ]);
        $results = [];
        foreach ($subjects as $subject) {
            $results[] = new MetricResult($this->definition, $subject, ($this->measure)($subject));
        }

        return $results;
    }

    public function should(): MetricPredicates
    {
        return new MetricPredicates($this, RuleMood::Should);
    }

    public function shouldNot(): MetricPredicates
    {
        return new MetricPredicates($this, RuleMood::ShouldNot);
    }
}
