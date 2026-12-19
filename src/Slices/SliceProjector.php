<?php

declare(strict_types=1);

namespace ArchUnitPHP\Slices;

use ArchUnitPHP\Common\Extraction\ProjectAnalysis;
use ArchUnitPHP\Common\Projection\GroupingProjector;
use ArchUnitPHP\Common\Projection\NodeGroup;

/** @internal Adapts the shared group graph to slice information. */
final class SliceProjector
{
    public static function project(ProjectAnalysis $analysis, SliceMapping $mapping): SliceSnapshot
    {
        $grouped = GroupingProjector::project($analysis, $mapping);

        return new SliceSnapshot(
            array_map(
                static fn (NodeGroup $group): SliceInfo => new SliceInfo($group->name, $group->files),
                $grouped->groups,
            ),
            $grouped->graph,
            $analysis->diagnostics,
        );
    }
}
