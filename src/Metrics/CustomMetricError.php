<?php

declare(strict_types=1);

namespace ArchUnitPHP\Metrics;

use ArchUnitPHP\Common\Error\UserError;
use Throwable;

final class CustomMetricError extends UserError
{
    public function __construct(
        string $message,
        public readonly string $metricId,
        public readonly MetricScope $scope,
        public readonly string $subjectName,
        ?Throwable $previous = null,
    ) {
        parent::__construct($message, previous: $previous);
    }
}
