<?php

declare(strict_types=1);

namespace FixtureTypes\Domain;

use FixtureTypes\Contract\Port;

enum State implements Port
{
    case Ready;
}
