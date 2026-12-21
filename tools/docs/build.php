<?php

declare(strict_types=1);

use ArchUnitPHP\Tools\Documentation\SiteBuilder;

require dirname(__DIR__, 2) . '/vendor/autoload.php';

$root = str_replace('\\', '/', dirname(__DIR__, 2));
$output = $argv[1] ?? $root . '/build/site';
$version = $argv[2] ?? 'preview';
(new SiteBuilder($root, $output, $version, array_slice($argv ?? [], 3)))->build();
fwrite(STDOUT, "Documentation built at $output\n");
