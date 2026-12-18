<?php

declare(strict_types=1);

namespace ArchUnitPHP\Slices;

use ArchUnitPHP\Common\Matching\MatchTarget;
use ArchUnitPHP\Common\Matching\PatternSet;

final readonly class SliceInfo
{
    /** @param list<string> $files */
    public function __construct(public string $name, public array $files)
    {
    }

    /** @internal */
    public function matches(PatternSet $selection): bool
    {
        return $selection->matches(fn (MatchTarget $target): string|array => match ($target) {
            MatchTarget::SliceName => $this->name,
            default => $this->files,
        });
    }
}
