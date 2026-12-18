<?php

declare(strict_types=1);

use ArchUnitPHP\ArchUnit;
use ArchUnitPHP\Common\Extraction\AstExtractor;
use ArchUnitPHP\Common\Source\ProjectRelativePath;
use ArchUnitPHP\Testing\ArchAssert;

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

$project = __DIR__ . '/architecture-example';
mkdir($project);
mkdir($project . '/src');
file_put_contents($project . '/composer.json', '{"autoload":{"classmap":["src"]}}');
file_put_contents($project . '/src/Target.php', '<?php');
file_put_contents($project . '/src/Caller.php', '<?php require __DIR__ . "/Target.php";');

$rule = ArchUnit::projectFiles($project)->inFile('src/Caller.php')
    ->shouldNot()->dependOnFiles()->inFile('src/Target.php');
ArchAssert::fails($rule);
file_put_contents($project . '/src/Caller.php', '<?php');
ArchAssert::passes($rule);

fwrite(STDOUT, "Clean Composer consumer passed.\n");
