<?php

declare(strict_types=1);

namespace Beta;

use Shared\Thing;
use Toolkit\Client;
use WorkspaceCommon\Port;

final class Consumer
{
    public function own(Thing $thing): Thing
    {
        return $thing;
    }

    public function inaccessible(Port $port, Client $client): void
    {
    }
}
