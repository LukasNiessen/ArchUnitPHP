<?php

declare(strict_types=1);

namespace Both;

use Shared\Thing;

final class Ambiguous
{
    public function __construct(public Thing $thing)
    {
    }
}
