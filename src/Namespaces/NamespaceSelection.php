<?php

declare(strict_types=1);

namespace ArchUnitPHP\Namespaces;

use ArchUnitPHP\Common\Extraction\ProjectContext;
use ArchUnitPHP\Common\FluentApi\RuleMood;
use ArchUnitPHP\Common\Matching\MatchTarget;
use ArchUnitPHP\Common\Matching\Pattern;
use ArchUnitPHP\Common\Matching\PatternSet;

final readonly class NamespaceSelection
{
    use NamespaceSelectors;

    private function __construct(public ProjectContext $project, private PatternSet $selection)
    {
    }

    /** @internal */
    public static function forProject(ProjectContext $project): self
    {
        return new self($project, PatternSet::all());
    }

    public function should(): NamespacePredicates
    {
        return new NamespacePredicates($this, RuleMood::Should);
    }

    public function shouldNot(): NamespacePredicates
    {
        return new NamespacePredicates($this, RuleMood::ShouldNot);
    }

    public function except(Pattern|string ...$patterns): self
    {
        return new self($this->project, $this->selection->except(MatchTarget::NamespaceName, ...$patterns));
    }

    /**
     * @param list<NamespaceInfo> $namespaces
     * @return list<NamespaceInfo>
     * @internal
     */
    public function selectedNamespaces(array $namespaces): array
    {
        return array_values(array_filter(
            $namespaces,
            fn (NamespaceInfo $namespace): bool => $namespace->matches($this->selection),
        ));
    }

    protected function refine(MatchTarget $target, Pattern|string ...$patterns): static
    {
        return new self($this->project, $this->selection->with($target, ...$patterns));
    }
}
