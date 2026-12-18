<?php

declare(strict_types=1);

namespace FixtureSlices\Modules\Orders;

use FixtureSlices\Modules\Billing\Invoice;
use FixtureSlices\Shared\Clock;

final class CreateOrder
{
    public function create(Clock $clock): Order
    {
        return new Order(new Invoice());
    }
}
