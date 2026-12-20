<?php

declare(strict_types=1);

namespace ArchUnitPHP\Slices;

use ArchUnitPHP\Common\Assertion\ProjectedPolicies;
use ArchUnitPHP\Common\Assertion\RuleMetadata;
use ArchUnitPHP\Common\Error\UserError;
use ArchUnitPHP\Common\FluentApi\Checkable;
use ArchUnitPHP\Common\FluentApi\CheckOptions;
use ArchUnitPHP\Common\FluentApi\RuleMood;
use ArchUnitPHP\Common\Matching\MatchTarget;
use ArchUnitPHP\Common\Matching\Pattern;
use ArchUnitPHP\Common\Matching\PatternSet;

final readonly class SliceDependencyRule implements Checkable
{
    use SliceSelectors;

    /** @internal */
    public function __construct(
        private SliceSelection $subjects,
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
            ($this->objects ?? PatternSet::all())->except(MatchTarget::SliceName, ...$patterns),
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
        $objects = $this->objects ?? throw new UserError('A slice dependency rule requires an object selector.');
        $rule = new RuleMetadata('slices.depend-on-slices', $this->rationale);
        $mood = $this->mood;
        $terminal = new SliceRule(
            $this->subjects,
            $rule,
            static function (
                RuleMetadata $rule,
                array $subjects,
                SliceSnapshot $snapshot,
                CheckOptions $options,
            ) use (
                $objects,
                $mood,
            ): array {
                $targets = [];
                foreach ($snapshot->slices as $slice) {
                    if ($slice->matches($objects)) {
                        $targets[] = $slice->name;
                    }
                }

                return ProjectedPolicies::dependencies($snapshot->graph, $subjects, $targets, $rule, $mood);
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
