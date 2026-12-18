<?php

declare(strict_types=1);

namespace FixtureLayers\Infrastructure;

use FixtureLayers\Domain\Service;

final class Repository
{
    public function service(): Service
    {
        return new Service();
    }
}
