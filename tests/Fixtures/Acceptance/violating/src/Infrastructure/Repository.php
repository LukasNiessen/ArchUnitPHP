<?php

declare(strict_types=1);

namespace Acceptance\Infrastructure;

use Acceptance\Api\Service;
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

    public function backReference(Service $service): Service
    {
        return $service;
    }
}
