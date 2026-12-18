<?php

declare(strict_types=1);

namespace FixtureLayers\Api;

use FixtureLayers\Domain\Service;
use FixtureLayers\Infrastructure\Repository;

final class Endpoint
{
    public function __construct(public Service $service, public Repository $repository)
    {
    }
}
