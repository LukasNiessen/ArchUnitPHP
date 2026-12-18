<?php

declare(strict_types=1);

namespace ArchUnitPHP\Slices;

use ArchUnitPHP\Common\Extraction\ProjectContext;

final readonly class SliceSourceStage
{
    /** @internal */
    public function __construct(private ProjectContext $project)
    {
    }

    public function byFolder(string $base = '', int $depth = 1): SliceSelection
    {
        return $this->using(SliceMapping::byFolder($base, $depth));
    }

    public function byNamespace(string $base = '', int $depth = 1): SliceSelection
    {
        return $this->using(SliceMapping::byNamespace($base, $depth));
    }

    public function byRegex(
        string $expression,
        int|string $capture = 1,
        SliceSource $source = SliceSource::FilePath,
    ): SliceSelection {
        return $this->using(SliceMapping::byRegex($expression, $capture, $source));
    }

    public function using(SliceMapping $mapping): SliceSelection
    {
        return SliceSelection::forProject($this->project, $mapping);
    }
}
