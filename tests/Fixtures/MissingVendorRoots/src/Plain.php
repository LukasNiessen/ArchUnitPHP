<?php

declare(strict_types=1);

namespace App;

final class Plain
{
    public function present(): \Shipped\Present
    {
        return new \Shipped\Present();
    }
}
