<?php

declare(strict_types=1);

namespace ArchUnitPHP\Common\Assertion;

use ArchUnitPHP\Common\FluentApi\RuleMood;
use ArchUnitPHP\Common\Projection\CycleOptions;
use ArchUnitPHP\Common\Projection\CycleWitness;
use ArchUnitPHP\Common\Projection\GraphCycles;
use ArchUnitPHP\Common\Projection\ProjectedGraph;

/** @internal Pure assertions shared by semantic graph views. */
final class ProjectedPolicies
{
    /**
     * @param list<string> $subjects
     * @param list<string> $objects
     * @return list<ProjectedDependencyViolation>
     */
    public static function dependencies(
        ProjectedGraph $graph,
        array $subjects,
        array $objects,
        RuleMetadata $rule,
        RuleMood $mood,
    ): array {
        $sources = array_fill_keys($subjects, true);
        $targets = array_fill_keys($objects, true);
        $violations = [];
        foreach ($graph->edges as $edge) {
            if (isset($sources[$edge->sourceLabel]) && !$mood->accepts(isset($targets[$edge->targetLabel]))) {
                $violations[] = new ProjectedDependencyViolation($rule, $edge, $mood);
            }
        }

        return $violations;
    }

    /**
     * @param list<string> $subjects
     * @return list<CycleViolation|MissingCycleViolation>
     */
    public static function cycles(
        ProjectedGraph $graph,
        array $subjects,
        RuleMetadata $rule,
        RuleMood $mood,
        CycleOptions $options,
    ): array {
        $cycles = GraphCycles::enumerate($graph, $options);
        if ($mood->accepts($cycles->cycles === [])) {
            return [];
        }
        if ($cycles->cycles === []) {
            return [new MissingCycleViolation($rule, $subjects)];
        }

        return array_map(
            static fn (CycleWitness $witness): CycleViolation => new CycleViolation(
                $rule,
                $witness,
                $cycles->truncated,
            ),
            GraphCycles::witnesses($graph, $cycles),
        );
    }
}
