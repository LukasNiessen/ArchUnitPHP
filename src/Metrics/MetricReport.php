<?php

declare(strict_types=1);

namespace ArchUnitPHP\Metrics;

use ArchUnitPHP\Common\Error\TechnicalError;
use ArchUnitPHP\Common\Error\UserError;
use ArchUnitPHP\Common\FluentApi\Checkable;
use ArchUnitPHP\Common\FluentApi\CheckOptions;
use ArchUnitPHP\Common\Logging\CheckLog;
use ArchUnitPHP\Common\Reporting\GraphReportSource;

final readonly class MetricReport
{
    /**
     * @param list<MetricQuery> $queries
     * @param list<MetricResult> $results
     * @param list<Checkable> $checks
     */
    private function __construct(
        private array $queries,
        private array $results,
        private array $checks,
        private ?GraphReportSource $graph,
    ) {
    }

    public static function create(): self
    {
        return new self([], [], [], null);
    }

    public function withMetrics(MetricQuery ...$queries): self
    {
        return new self([...$this->queries, ...array_values($queries)], $this->results, $this->checks, $this->graph);
    }

    public function withResults(MetricResult ...$results): self
    {
        return new self($this->queries, [...$this->results, ...array_values($results)], $this->checks, $this->graph);
    }

    public function withChecks(Checkable ...$checks): self
    {
        return new self($this->queries, $this->results, [...$this->checks, ...array_values($checks)], $this->graph);
    }

    public function withGraph(GraphReportSource $graph): self
    {
        return new self($this->queries, $this->results, $this->checks, $graph);
    }

    public function render(?CheckOptions $options = null): string
    {
        return CheckLog::run($options, 'metrics.report', $this->evaluate(...));
    }

    private function evaluate(CheckOptions $options): string
    {
        if ($this->queries === [] && $this->results === [] && $this->checks === [] && $this->graph === null) {
            throw new UserError('A report requires at least one metric, check, or graph.');
        }
        $results = $this->results;
        foreach ($this->queries as $query) {
            array_push($results, ...$query->results($options));
        }
        $violations = [];
        foreach ($this->checks as $check) {
            array_push($violations, ...$check->check($options));
        }

        return MetricReportRenderer::render(
            $results,
            $this->graph?->reportData($options),
            $violations,
            count($this->checks),
        );
    }

    public function export(string $path, ?CheckOptions $options = null): void
    {
        $contents = $this->render($options);
        if (@file_put_contents($path, $contents, LOCK_EX) !== strlen($contents)) {
            throw new TechnicalError('Cannot write the metrics report to ' . $path . '.');
        }
    }
}
