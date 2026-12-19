<?php

declare(strict_types=1);

namespace ArchUnitPHP\Slices;

use ArchUnitPHP\Common\Extraction\ProjectContext;
use ArchUnitPHP\Common\FluentApi\CheckOptions;
use ArchUnitPHP\Common\FluentApi\RuleMood;
use ArchUnitPHP\Common\Matching\MatchTarget;
use ArchUnitPHP\Common\Matching\Pattern;
use ArchUnitPHP\Common\Matching\PatternSet;
use ArchUnitPHP\Common\Projection\GraphProjector;

final readonly class SliceSelection
{
    use SliceSelectors;

    private function __construct(
        public ProjectContext $project,
        public SliceMapping $mapping,
        private PatternSet $selection,
    ) {
    }

    /** @internal */
    public static function forProject(ProjectContext $project, SliceMapping $mapping): self
    {
        return new self($project, $mapping, PatternSet::all());
    }

    public function should(): SlicePredicates
    {
        return new SlicePredicates($this, RuleMood::Should);
    }

    public function shouldNot(): SlicePredicates
    {
        return new SlicePredicates($this, RuleMood::ShouldNot);
    }

    public function except(Pattern|string ...$patterns): self
    {
        return new self($this->project, $this->mapping, $this->selection->except(MatchTarget::SliceName, ...$patterns));
    }

    public function snapshot(?CheckOptions $options = null): SliceSnapshot
    {
        $full = SliceProjector::project($this->project->analyze($options), $this->mapping);
        $slices = $this->selectedSlices($full->slices);
        $labels = array_map(static fn (SliceInfo $slice): string => $slice->name, $slices);

        return new SliceSnapshot($slices, GraphProjector::induced($full->graph, $labels), $full->diagnostics);
    }

    public function renderPlantUml(?CheckOptions $options = null): string
    {
        return $this->snapshot($options)->renderPlantUml();
    }

    public function exportPlantUml(string $path, ?CheckOptions $options = null): void
    {
        $this->snapshot($options)->exportPlantUml($path);
    }

    /**
     * @param list<SliceInfo> $slices
     * @return list<SliceInfo>
     * @internal
     */
    public function selectedSlices(array $slices): array
    {
        return array_values(array_filter($slices, fn (SliceInfo $slice): bool => $slice->matches($this->selection)));
    }

    protected function refine(MatchTarget $target, Pattern|string ...$patterns): static
    {
        return new self($this->project, $this->mapping, $this->selection->with($target, ...$patterns));
    }
}
