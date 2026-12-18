<?php

declare(strict_types=1);

namespace ArchUnitPHP\Slices;

use ArchUnitPHP\Common\Error\UserError;

final readonly class DiagramDependency
{
    public function __construct(public string $source, public string $target)
    {
        if ($source === $target) {
            throw new UserError('A slice diagram dependency must connect distinct components.');
        }
    }

    /** @internal */
    public function key(): string
    {
        return $this->source . "\0" . $this->target;
    }
}
