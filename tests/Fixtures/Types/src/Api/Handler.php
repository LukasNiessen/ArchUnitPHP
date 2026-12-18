<?php

declare(strict_types=1);

namespace FixtureTypes\Api;

use FixtureTypes\Contract\Port;
use FixtureTypes\Domain\State;
use FixtureTypes\Support\Base;
use FixtureTypes\Support\Feature;
use FixtureTypes\Support\Marker;

#[Marker]
final class Handler extends Base implements Port
{
    use Feature;

    public function handle(State $state, Worker $worker): State
    {
        return $state;
    }
}
