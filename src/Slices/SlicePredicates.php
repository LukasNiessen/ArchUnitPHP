<?php

declare(strict_types=1);

namespace ArchUnitPHP\Slices;

use ArchUnitPHP\Common\Assertion\ProjectedPolicies;
use ArchUnitPHP\Common\Assertion\RuleMetadata;
use ArchUnitPHP\Common\FluentApi\CheckOptions;
use ArchUnitPHP\Common\FluentApi\RuleMood;
use ArchUnitPHP\Common\Projection\GraphProjector;

final readonly class SlicePredicates
{
    /** @internal */
    public function __construct(private SliceSelection $subjects, private RuleMood $mood)
    {
    }

    public function dependOnSlices(): SliceDependencyRule
    {
        return new SliceDependencyRule($this->subjects, $this->mood);
    }

    public function dependOnEachOther(): SliceRule
    {
        $rule = new RuleMetadata('slices.depend-on-each-other');
        $mood = $this->mood;

        return new SliceRule(
            $this->subjects,
            $rule,
            static fn (array $names, SliceSnapshot $graph, CheckOptions $options): array =>
                ProjectedPolicies::dependencies($graph->graph, $names, $names, $rule, $mood),
        );
    }

    public function adhereToPlantUml(PlantUmlDiagram|string $diagram): SliceRule
    {
        $rule = new RuleMetadata('slices.adhere-to-plantuml');
        $mood = $this->mood;

        return new SliceRule(
            $this->subjects,
            $rule,
            static fn (array $names, SliceSnapshot $snapshot, CheckOptions $options): array =>
                DiagramAssertions::differences(
                    GraphProjector::induced($snapshot->graph, $names),
                    $names,
                    is_string($diagram) ? PlantUmlDiagram::read($diagram) : $diagram,
                    $rule,
                    $mood,
                ),
            violationIsConclusive: false,
        );
    }
}
