<?php

declare(strict_types=1);

namespace Fixture\Prefix;

use Fixture\{Targets as Internal};
use Vendor\Library;

function run(): void
{
    new Internal\Local();
    new Library\Client();
}
