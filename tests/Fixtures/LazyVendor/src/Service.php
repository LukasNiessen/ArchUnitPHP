<?php

declare(strict_types=1);

namespace App;

use Dev\Hidden;
use Legacy\Mapped;
use Runtime\Client;

final class Service
{
    public function run(Client $client, Mapped $mapped, Hidden $hidden): string
    {
        return \Runtime\helper();
    }
}
