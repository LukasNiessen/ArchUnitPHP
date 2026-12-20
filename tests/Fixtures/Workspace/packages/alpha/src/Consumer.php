<?php

declare(strict_types=1);

namespace Alpha;

use Alpha\Specific\Item;
use Shared\Thing;
use Toolkit\Client;
use WorkspaceCommon\Port;

final class Consumer
{
    public function __construct(
        public Thing $thing,
        public Port $port,
        public Item $item,
        public Client $client,
    ) {
    }
}
