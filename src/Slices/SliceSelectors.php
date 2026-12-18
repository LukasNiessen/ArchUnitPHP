<?php

declare(strict_types=1);

namespace ArchUnitPHP\Slices;

use ArchUnitPHP\Common\Matching\MatchTarget;
use ArchUnitPHP\Common\Matching\Pattern;
use ArchUnitPHP\Common\Source\ProjectRelativePath;

/** @internal Shared subject and object selectors for slices. */
trait SliceSelectors
{
    public function withName(Pattern|string ...$patterns): static
    {
        return $this->refine(MatchTarget::SliceName, ...$patterns);
    }

    public function inFile(string ...$paths): static
    {
        $patterns = [];
        foreach ($paths as $path) {
            $patterns[] = Pattern::literal((new ProjectRelativePath($path))->value);
        }

        return $this->refine(MatchTarget::Path, ...$patterns);
    }

    public function inPath(Pattern|string ...$patterns): static
    {
        return $this->refine(MatchTarget::Path, ...$patterns);
    }

    public function inFolder(Pattern|string ...$patterns): static
    {
        return $this->refine(MatchTarget::Folder, ...$patterns);
    }

    abstract protected function refine(MatchTarget $target, Pattern|string ...$patterns): static;
}
