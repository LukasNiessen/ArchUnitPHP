<?php

declare(strict_types=1);

namespace Acceptance\Api;

use Acceptance\Domain\Port;
use Acceptance\Infrastructure\Repository;
use AcceptanceLegacy\Clock;

use function Acceptance\Bootstrap\baseValue;

final class Service
{
    public function __construct(private Port $port, private Clock $clock)
    {
    }

    public function execute(): int
    {
        require __DIR__ . '/../../bootstrap/settings.php';

        return baseValue();
    }

    public function repository(): Repository
    {
        return new Repository();
    }

    public function resolve(string $class): object
    {
        return new $class();
    }
}
