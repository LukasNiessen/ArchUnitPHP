<?php

declare(strict_types=1);

namespace ArchUnitPHP\Types;

use ArchUnitPHP\Common\Assertion\ProjectedPolicies;
use ArchUnitPHP\Common\Assertion\RuleMetadata;
use ArchUnitPHP\Common\Error\UserError;
use ArchUnitPHP\Common\Extraction\DependencyCompleteness;
use ArchUnitPHP\Common\Extraction\ProjectAnalysis;
use ArchUnitPHP\Common\FluentApi\Checkable;
use ArchUnitPHP\Common\FluentApi\CheckOptions;
use ArchUnitPHP\Common\FluentApi\RuleMood;
use ArchUnitPHP\Common\Matching\MatchTarget;
use ArchUnitPHP\Common\Matching\Pattern;
use ArchUnitPHP\Common\Matching\PatternSet;
use ArchUnitPHP\Common\Projection\SymbolProjector;

final readonly class TypeDependencyRule implements Checkable
{
    use TypeSelectors;

    /** @internal */
    public function __construct(
        private TypeSelection $subjects,
        private RuleMood $mood,
        private ?PatternSet $objects = null,
        private ?string $rationale = null,
    ) {
    }

    public function except(Pattern|string ...$patterns): self
    {
        return new self(
            $this->subjects,
            $this->mood,
            ($this->objects ?? PatternSet::all())->except(MatchTarget::TypeName, ...$patterns),
            $this->rationale,
        );
    }

    public function because(string $rationale): self
    {
        RuleMetadata::validateRationale($rationale);

        return new self($this->subjects, $this->mood, $this->objects, $rationale);
    }

    public function check(?CheckOptions $options = null): array
    {
        $objects = $this->objects ?? throw new UserError('A type dependency rule requires an object selector.');
        $rule = new RuleMetadata('types.depend-on-types', $this->rationale);
        $mood = $this->mood;
        $terminal = new TypeRule(
            $this->subjects,
            $rule,
            static function (
                RuleMetadata $rule,
                array $subjects,
                array $types,
                ProjectAnalysis $analysis,
                CheckOptions $options,
            ) use (
                $objects,
                $mood,
            ): array {
                $names = array_map(static fn (TypeInfo $type): string => $type->label, $subjects);
                $paths = array_map(static fn (TypeInfo $type): string => $type->file, $subjects);
                $targets = [];
                foreach ($types as $type) {
                    if ($type->matches($objects)) {
                        $targets[] = $type->label;
                    }
                }

                $violations = ProjectedPolicies::dependencies(
                    SymbolProjector::types($analysis),
                    $names,
                    $targets,
                    $rule,
                    $mood,
                );
                DependencyCompleteness::requireKnown($analysis, $paths, $options->strictness, $violations !== []);

                return $violations;
            },
        );

        return $terminal->check($options);
    }

    protected function refine(MatchTarget $target, Pattern|string ...$patterns): static
    {
        return new self(
            $this->subjects,
            $this->mood,
            ($this->objects ?? PatternSet::all())->with($target, ...$patterns),
            $this->rationale,
        );
    }
}
