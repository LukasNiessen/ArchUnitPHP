<?php

declare(strict_types=1);

namespace ArchUnitPHP\Files;

use ArchUnitPHP\Common\Extraction\ProjectContext;
use ArchUnitPHP\Common\FluentApi\RuleMood;
use ArchUnitPHP\Common\Matching\MatchTarget;
use ArchUnitPHP\Common\Matching\Pattern;
use ArchUnitPHP\Common\Matching\PatternSet;
use ArchUnitPHP\Common\Projection\ProjectedGraph;

final readonly class FileSelection
{
    use FileSelectors;

    private function __construct(public ProjectContext $project, private PatternSet $selection)
    {
    }

    /** @internal */
    public static function forProject(ProjectContext $project): self
    {
        return new self($project, PatternSet::all());
    }

    public function should(): FilePredicates
    {
        return new FilePredicates($this, RuleMood::Should);
    }

    public function shouldNot(): FilePredicates
    {
        return new FilePredicates($this, RuleMood::ShouldNot);
    }

    public function except(Pattern|string ...$patterns): self
    {
        return new self($this->project, $this->selection->except(MatchTarget::Path, ...$patterns));
    }

    /**
     * @internal Uses the already analyzed and projected graph.
     * @return list<string>
     */
    public function selectedFiles(ProjectedGraph $graph): array
    {
        $files = [];
        foreach ($graph->nodes as $node) {
            if ($this->selection->matches(static fn (): string => $node->label)) {
                $files[] = $node->label;
            }
        }

        return $files;
    }

    protected function refine(MatchTarget $target, Pattern|string ...$patterns): static
    {
        return new self($this->project, $this->selection->with($target, ...$patterns));
    }
}
