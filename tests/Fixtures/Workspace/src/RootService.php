<?php

declare(strict_types=1);

namespace WorkspaceRoot;

use Shared\Thing;
use WorkspaceCommon\Port;

final class RootService
{
    public function __construct(public Thing $thing, public Port $port)
    {
    }
}
