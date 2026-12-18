<?php

declare(strict_types=1);

namespace ArchUnitPHP\Slices;

use ArchUnitPHP\Common\Assertion\RuleMetadata;
use ArchUnitPHP\Common\FluentApi\RuleMood;
use ArchUnitPHP\Common\Projection\ProjectedGraph;

/** @internal Compares an induced slice projection with an exact component diagram. */
final class DiagramAssertions
{
    /**
     * @param list<string> $subjects
     * @return list<DiagramViolation>
     */
    public static function differences(
        ProjectedGraph $graph,
        array $subjects,
        PlantUmlDiagram $diagram,
        RuleMetadata $rule,
        RuleMood $mood,
    ): array {
        $violations = [];
        foreach (array_diff($subjects, $diagram->components) as $component) {
            $violations[] = new DiagramViolation($rule, DiagramDifference::MissingComponent, $component);
        }
        foreach (array_diff($diagram->components, $subjects) as $component) {
            $violations[] = new DiagramViolation($rule, DiagramDifference::ExtraComponent, $component);
        }

        $allowed = [];
        foreach ($diagram->allowed as $dependency) {
            $allowed[$dependency->key()] = $dependency;
        }
        $forbidden = [];
        foreach ($diagram->forbidden as $dependency) {
            $forbidden[$dependency->key()] = true;
        }

        $actual = [];
        foreach ($graph->edges as $edge) {
            $key = (new DiagramDependency($edge->sourceLabel, $edge->targetLabel))->key();
            $actual[$key] = true;
            $difference = match (true) {
                isset($forbidden[$key]) => DiagramDifference::ForbiddenDependency,
                !isset($allowed[$key]) => DiagramDifference::MissingDependency,
                default => null,
            };
            if ($difference !== null) {
                $violations[] = new DiagramViolation($rule, $difference, $edge->sourceLabel, $edge->targetLabel, $edge);
            }
        }
        foreach (array_diff_key($allowed, $actual) as $dependency) {
            $violations[] = new DiagramViolation(
                $rule,
                DiagramDifference::ExtraDependency,
                $dependency->source,
                $dependency->target,
            );
        }

        if ($mood === RuleMood::ShouldNot) {
            return $violations === [] ? [new DiagramViolation($rule, DiagramDifference::UnexpectedAdherence)] : [];
        }

        return $violations;
    }
}
