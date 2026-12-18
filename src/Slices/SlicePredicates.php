<?php

declare(strict_types=1);

namespace ArchUnitPHP\Slices;

use ArchUnitPHP\Common\Assertion\ProjectedPolicies;
use ArchUnitPHP\Common\Assertion\RuleMetadata;
use ArchUnitPHP\Common\FluentApi\CheckOptions;
use ArchUnitPHP\Common\FluentApi\RuleMood;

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
}
