<?php

declare(strict_types=1);

namespace Fixture\External;

use DateTimeImmutable as NativeClock;

final class Clock
{
    public function now(): NativeClock
    {
        strlen('time');

        return new NativeClock();
    }
}
