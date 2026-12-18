<?php

declare(strict_types=1);

namespace ArchUnitPHP\Namespaces;

use ArchUnitPHP\Common\Assertion\ProjectedPolicies;
use ArchUnitPHP\Common\Assertion\RuleMetadata;
use ArchUnitPHP\Common\Extraction\ProjectAnalysis;
use ArchUnitPHP\Common\FluentApi\CheckOptions;
use ArchUnitPHP\Common\FluentApi\RuleMood;
use ArchUnitPHP\Common\Projection\CycleOptions;
use ArchUnitPHP\Common\Projection\GraphProjector;
use ArchUnitPHP\Common\Projection\SymbolProjector;

final readonly class NamespacePredicates
{
    /** @internal */
    public function __construct(private NamespaceSelection $subjects, private RuleMood $mood)
    {
    }

    public function dependOnNamespaces(): NamespaceDependencyRule
    {
        return new NamespaceDependencyRule($this->subjects, $this->mood);
    }

    public function haveNoCycles(?CycleOptions $cycleOptions = null): NamespaceRule
    {
        $cycleOptions ??= new CycleOptions();
        $rule = new RuleMetadata('namespaces.have-no-cycles');
        $mood = $this->mood;

        return new NamespaceRule(
            $this->subjects,
            $rule,
            static fn (array $names, array $all, ProjectAnalysis $analysis, CheckOptions $options): array =>
                ProjectedPolicies::cycles(
                    GraphProjector::induced(
                        SymbolProjector::namespaces($analysis, $cycleOptions->includeSelfLoops),
                        $names,
                    ),
                    $names,
                    $rule,
                    $mood,
                    $cycleOptions,
                ),
            $mood === RuleMood::Should,
        );
    }
}
