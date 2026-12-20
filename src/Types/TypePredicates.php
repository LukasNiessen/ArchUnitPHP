<?php

declare(strict_types=1);

namespace ArchUnitPHP\Types;

use ArchUnitPHP\Common\Assertion\ProjectedPolicies;
use ArchUnitPHP\Common\Assertion\RuleMetadata;
use ArchUnitPHP\Common\Extraction\DependencyCompleteness;
use ArchUnitPHP\Common\Extraction\ProjectAnalysis;
use ArchUnitPHP\Common\FluentApi\CheckOptions;
use ArchUnitPHP\Common\FluentApi\RuleMood;
use ArchUnitPHP\Common\Projection\CycleOptions;
use ArchUnitPHP\Common\Projection\GraphProjector;
use ArchUnitPHP\Common\Projection\SymbolProjector;

final readonly class TypePredicates
{
    /** @internal */
    public function __construct(private TypeSelection $subjects, private RuleMood $mood)
    {
    }

    public function dependOnTypes(): TypeDependencyRule
    {
        return new TypeDependencyRule($this->subjects, $this->mood);
    }

    public function haveNoCycles(?CycleOptions $cycleOptions = null): TypeRule
    {
        $cycleOptions ??= new CycleOptions();
        $rule = new RuleMetadata('types.have-no-cycles');
        $mood = $this->mood;

        return new TypeRule(
            $this->subjects,
            $rule,
            static function (
                RuleMetadata $rule,
                array $subjects,
                array $all,
                ProjectAnalysis $analysis,
                CheckOptions $options,
            ) use (
                $cycleOptions,
                $mood,
            ): array {
                $names = array_map(static fn (TypeInfo $type): string => $type->label, $subjects);
                $paths = array_map(static fn (TypeInfo $type): string => $type->file, $subjects);
                $graph = SymbolProjector::types($analysis, $cycleOptions->includeSelfLoops);
                $violations = ProjectedPolicies::cycles(
                    GraphProjector::induced($graph, $names),
                    $names,
                    $rule,
                    $mood,
                    $cycleOptions,
                );
                DependencyCompleteness::requireKnown(
                    $analysis,
                    $paths,
                    $options->strictness,
                    $mood === RuleMood::Should && $violations !== [],
                );

                return $violations;
            },
        );
    }
}
