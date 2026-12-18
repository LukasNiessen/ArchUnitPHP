<?php

declare(strict_types=1);

namespace ArchUnitPHP\Metrics;

final readonly class MetricResult
{
    public function __construct(
        public MetricDefinition $metric,
        public MetricSubject $subject,
        public MetricValue $measurement,
    ) {
    }
}
