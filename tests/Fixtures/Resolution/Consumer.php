<?php

declare(strict_types=1);

namespace Fixture\Consumer;

use Fixture\Library\{Item as Imported, function makeItem as create, const CAPACITY as LIMIT};

function sample(): void
{
    new Imported();
    new \Fixture\Library\Item();
    new namespace\Local();
    create();
    PRIMARY();
    fallback();
    unknown();
    $limit = LIMIT + VALUE + value;
}
