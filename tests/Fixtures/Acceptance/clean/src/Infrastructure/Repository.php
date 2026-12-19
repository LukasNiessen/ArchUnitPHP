<?php

declare(strict_types=1);

namespace Acceptance\Infrastructure;

use Acceptance\Domain\Port;
use AcceptanceVendor\Client;

final class Repository implements Port
{
    public function save(): void
    {
    }

    public function client(): Client
    {
        return new Client();
    }
}
