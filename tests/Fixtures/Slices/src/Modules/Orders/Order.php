<?php

declare(strict_types=1);

namespace FixtureSlices\Modules\Orders;

use FixtureSlices\Modules\Billing\Invoice;

final class Order
{
    public function __construct(public Invoice $invoice)
    {
    }
}
