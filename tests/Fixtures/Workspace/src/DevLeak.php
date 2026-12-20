<?php

declare(strict_types=1);

namespace WorkspaceRoot;

use AlphaDev\Check;

final class DevLeak
{
    public function __construct(public Check $check)
    {
    }
}
