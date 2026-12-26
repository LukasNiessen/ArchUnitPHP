<?php

declare(strict_types=1);

namespace App;

use Shipped\Present;
use Stale\Gone;

final class Service
{
    public function __construct(private Present $present)
    {
    }

    public function gone(): Gone
    {
        return new Gone($this->present);
    }
}
