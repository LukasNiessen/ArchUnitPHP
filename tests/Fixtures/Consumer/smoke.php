<?php

declare(strict_types=1);

use ArchUnitPHP\Common\Source\ProjectRelativePath;

require __DIR__ . '/vendor/autoload.php';

$path = new ProjectRelativePath('src\\Domain\\Order.php');
if ($path->value !== 'src/Domain/Order.php') {
    throw new RuntimeException('The installed package returned an unexpected file identity.');
}

if (class_exists(PHPUnit\Framework\TestCase::class)) {
    throw new RuntimeException('The production package pulled PHPUnit into the consumer.');
}

fwrite(STDOUT, "Clean Composer consumer passed.\n");
