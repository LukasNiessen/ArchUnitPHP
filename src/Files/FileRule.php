<?php

declare(strict_types=1);

namespace ArchUnitPHP\Files;

use ArchUnitPHP\Common\Assertion\EmptyTestViolation;
use ArchUnitPHP\Common\Assertion\RuleMetadata;
use ArchUnitPHP\Common\Assertion\Violation;
use ArchUnitPHP\Common\Extraction\ProjectAnalysis;
use ArchUnitPHP\Common\FluentApi\Checkable;
use ArchUnitPHP\Common\FluentApi\CheckOptions;
use ArchUnitPHP\Common\Projection\GraphMappers;
use ArchUnitPHP\Common\Projection\GraphProjector;
use ArchUnitPHP\Common\Projection\ProjectedGraph;
use Closure;

final readonly class FileRule implements Checkable
{
    /**
     * @internal
     * @param Closure(list<string>, ProjectedGraph, ProjectAnalysis, CheckOptions): list<Violation> $gather
     */
    public function __construct(
        private FileSelection $subjects,
        private RuleMetadata $rule,
        private Closure $gather,
    ) {
    }

    public function check(?CheckOptions $options = null): array
    {
        $options ??= new CheckOptions();
        $analysis = $this->subjects->project->analyze($options);
        if ($options->logger !== null) {
            foreach ($analysis->diagnostics as $diagnostic) {
                $options->logger->log('extraction.diagnostic', [
                    'code' => $diagnostic->code->value,
                    'path' => $diagnostic->location->path,
                    'line' => $diagnostic->location->line,
                    'kind' => $diagnostic->kind->value,
                ]);
            }
            foreach ($analysis->factsByFile as $facts) {
                foreach ($facts->suppressed as $reference) {
                    $options->logger->log('extraction.reference-ignored', [
                        'path' => $reference->location->path,
                        'line' => $reference->location->line,
                        'kind' => $reference->kind->value,
                    ]);
                }
            }
        }
        $graph = GraphProjector::project($analysis->graph, GraphMappers::perInternalEdge());
        $files = $this->subjects->selectedFiles($graph);

        if ($files === []) {
            return $options->allowEmptyTests ? [] : [new EmptyTestViolation($this->rule)];
        }

        $violations = ($this->gather)($files, $graph, $analysis, $options);
        usort($violations, static fn (Violation $left, Violation $right): int => $left->compare($right));

        return $violations;
    }
}
