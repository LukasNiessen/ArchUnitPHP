<?php

declare(strict_types=1);

namespace ArchUnitPHP\Common\Extraction;

use ArchUnitPHP\Common\Projection\Graph;
use ArchUnitPHP\Common\Source\ProjectSource;

/** @internal */
final readonly class ProjectAnalysis
{
    /** @param array<string, FileFacts> $factsByFile */
    public function __construct(public ProjectSource $source, public array $factsByFile, public Graph $graph)
    {
    }
}
