<?php

declare(strict_types=1);

namespace ArchUnitPHP\Types;

use ArchUnitPHP\Common\Extraction\ProjectContext;
use ArchUnitPHP\Common\FluentApi\RuleMood;
use ArchUnitPHP\Common\Matching\MatchTarget;
use ArchUnitPHP\Common\Matching\Pattern;
use ArchUnitPHP\Common\Matching\PatternSet;

final readonly class TypeSelection
{
    use TypeSelectors;

    private function __construct(public ProjectContext $project, private PatternSet $selection)
    {
    }

    /** @internal */
    public static function forProject(ProjectContext $project): self
    {
        return new self($project, PatternSet::all());
    }

    public function should(): TypePredicates
    {
        return new TypePredicates($this, RuleMood::Should);
    }

    public function shouldNot(): TypePredicates
    {
        return new TypePredicates($this, RuleMood::ShouldNot);
    }

    public function except(Pattern|string ...$patterns): self
    {
        return new self($this->project, $this->selection->except(MatchTarget::TypeName, ...$patterns));
    }

    /**
     * @param list<TypeInfo> $types
     * @return list<TypeInfo>
     * @internal
     */
    public function selectedTypes(array $types): array
    {
        return array_values(array_filter($types, fn (TypeInfo $type): bool => $type->matches($this->selection)));
    }

    protected function refine(MatchTarget $target, Pattern|string ...$patterns): static
    {
        return new self($this->project, $this->selection->with($target, ...$patterns));
    }
}
