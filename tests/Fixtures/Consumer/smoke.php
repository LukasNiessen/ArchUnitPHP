<?php

declare(strict_types=1);

use ArchUnitPHP\Common\Extraction\AstExtractor;
use ArchUnitPHP\Common\Source\ProjectRelativePath;

require __DIR__ . '/vendor/autoload.php';

$path = new ProjectRelativePath('src\\Domain\\Order.php');
if ($path->value !== 'src/Domain/Order.php') {
    throw new RuntimeException('The installed package returned an unexpected file identity.');
}

if (class_exists(PHPUnit\Framework\TestCase::class)) {
    throw new RuntimeException('The production package pulled PHPUnit into the consumer.');
}

$facts = (new AstExtractor())->extract('src/Example.php', '<?php namespace Demo; final class Example {}');
if (($facts->declarations[0]->name ?? null) !== 'Demo\\Example') {
    throw new RuntimeException('The installed parser could not extract a PHP declaration.');
}

fwrite(STDOUT, "Clean Composer consumer passed.\n");
