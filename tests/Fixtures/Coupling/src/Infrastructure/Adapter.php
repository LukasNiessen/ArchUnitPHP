<?php

declare(strict_types=1);

namespace FixtureCoupling\Infrastructure;

use FixtureCoupling\Api\Port;

final class Adapter
{
    public function __construct(public Port $port)
    {
    }
}
