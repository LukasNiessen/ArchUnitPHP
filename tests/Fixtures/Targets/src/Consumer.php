<?php

declare(strict_types=1);

namespace Fixture\Targets;

use Vendor\Library\Client;

function run(): void
{
    new Local();
    new Client();
    new \Vendor\Library\Generated();
    new \Missing\Package\Client();
    new \DateTimeImmutable();
    strlen('example');
    \Vendor\tools();
    include __DIR__ . '/../vendor/example/library/bootstrap.php';
    include 'https://example.invalid/library.php';
}
