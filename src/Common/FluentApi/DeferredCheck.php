<?php

declare(strict_types=1);

namespace ArchUnitPHP\Common\FluentApi;

use ArchUnitPHP\Common\Assertion\Violation;
use Closure;

/** @internal */
final readonly class DeferredCheck implements Checkable
{
    /** @param Closure(CheckOptions): list<Violation> $evaluate */
    public function __construct(private Closure $evaluate)
    {
    }

    public function check(?CheckOptions $options = null): array
    {
        return ($this->evaluate)($options ?? new CheckOptions());
    }
}
