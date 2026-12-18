<?php

declare(strict_types=1);

namespace ArchUnitPHP\Tests\Integration\Common\Extraction;

use ArchUnitPHP\ArchUnit;
use ArchUnitPHP\Common\Error\DiagnosticCode;
use ArchUnitPHP\Common\Error\SourceError;
use ArchUnitPHP\Common\Extraction\AnalysisOptions;
use ArchUnitPHP\Common\Extraction\GraphCache;
use ArchUnitPHP\Common\Extraction\ProjectAnalyzer;
use ArchUnitPHP\Common\FluentApi\CheckOptions;
use PHPUnit\Framework\TestCase;

final class GraphCacheTest extends TestCase
{
    public function testTheCacheBelongsToTheProjectContextAndCanBeCleared(): void
    {
        $files = ArchUnit::projectFiles(dirname(__DIR__, 3) . '/Fixtures/Architecture');
        $first = $files->project->analyze();
        self::assertSame($first, $files->inFolder('src')->project->analyze());

        $fresh = $files->project->analyze(new CheckOptions(clearGraphCache: true));
        self::assertNotSame($first, $fresh);
        self::assertTrue($first->graph->equals($fresh->graph));
        self::assertSame($fresh, $files->project->analyze());

        $separate = ArchUnit::projectFiles(dirname(__DIR__, 3) . '/Fixtures/Architecture');
        self::assertNotSame($fresh, $separate->project->analyze());
    }

    public function testExplicitCacheCanBeReusedAcrossScopesWithoutMixingThem(): void
    {
        $root = dirname(__DIR__, 3) . '/Fixtures/Architecture';
        $analyzer = new ProjectAnalyzer();
        $cache = new GraphCache();
        $all = $analyzer->analyze($root, cache: $cache);
        $scope = new AnalysisOptions(sourceRoots: ['src/Api']);
        $api = $analyzer->analyze($root, $scope, $cache);

        self::assertSame(['src/Api/Handler.php'], $api->source->paths());
        self::assertFalse($all->graph->equals($api->graph));
        self::assertSame($api, $analyzer->analyze($root, $scope, $cache));
        $other = $analyzer->analyze(dirname(__DIR__, 3) . '/Fixtures/Targets', cache: $cache);
        self::assertSame(['src/Consumer.php', 'src/Island.php', 'src/Local.php'], $other->source->paths());
    }

    public function testFilesManifestsAndVendorChangesInvalidateAnExistingContext(): void
    {
        $fixture = dirname(__DIR__, 3) . '/Fixtures/Targets';
        $temporary = tempnam(sys_get_temp_dir(), 'archunitphp');
        self::assertIsString($temporary);
        unlink($temporary);
        mkdir($temporary);
        $dirs = ['src', 'extra', 'vendor', 'vendor/composer', 'vendor/example', 'vendor/example/library',
            'vendor/example/library/src'];
        $paths = [
            'composer.json', 'src/Consumer.php', 'src/Island.php', 'src/Local.php',
            'vendor/composer/installed.json', 'vendor/example/library/composer.json',
            'vendor/example/library/bootstrap.php', 'vendor/example/library/src/Client.php',
        ];

        try {
            foreach ($dirs as $directory) {
                mkdir($temporary . '/' . $directory);
            }
            foreach ($paths as $path) {
                copy($fixture . '/' . $path, $temporary . '/' . $path);
            }
            $context = ArchUnit::projectFiles($temporary)->project;
            $first = $context->analyze();
            self::assertSame($first, $context->analyze());

            $client = $temporary . '/vendor/example/library/src/Client.php';
            file_put_contents($client, '<?php namespace Vendor\Library; class Renamed {}');
            $vendorChanged = $context->analyze();
            self::assertNotSame($first, $vendorChanged);
            self::assertFalse($first->graph->equals($vendorChanged->graph));

            $island = $temporary . '/src/Island.php';
            file_put_contents($island, '<?php class Invalid {');
            try {
                $context->analyze();
                self::fail('A failed parse cannot return a previous analysis.');
            } catch (SourceError $error) {
                self::assertSame('src/Island.php', $error->sourcePath);
            }
            copy($fixture . '/src/Island.php', $island);
            self::assertSame($vendorChanged, $context->analyze());

            file_put_contents($temporary . '/composer.json', '{"autoload":{"classmap":["extra"]}}');
            $manifestChanged = $context->analyze();
            self::assertSame([], $manifestChanged->source->paths());
            self::assertNotSame($vendorChanged, $manifestChanged);
        } finally {
            foreach ($paths as $path) {
                unlink($temporary . '/' . $path);
            }
            foreach (array_reverse($dirs) as $directory) {
                rmdir($temporary . '/' . $directory);
            }
            rmdir($temporary);
        }
    }

    public function testNewOutOfScopeIncludeTargetInvalidatesCachedDiagnostics(): void
    {
        $temporary = tempnam(sys_get_temp_dir(), 'archunitphp');
        self::assertIsString($temporary);
        unlink($temporary);
        mkdir($temporary);
        mkdir($temporary . '/src');
        file_put_contents($temporary . '/composer.json', '{"autoload":{"classmap":["src"]}}');
        file_put_contents($temporary . '/src/Caller.php', '<?php require __DIR__ . "/../outside.php";');

        try {
            $context = ArchUnit::projectFiles($temporary)->project;
            $missing = $context->analyze();
            self::assertSame(DiagnosticCode::MissingInclude, $missing->diagnostics[0]->code);
            self::assertSame($missing, $context->analyze());

            file_put_contents($temporary . '/outside.php', '<?php');
            $present = $context->analyze();
            self::assertNotSame($missing, $present);
            self::assertSame(DiagnosticCode::IncludeNotAnalyzed, $present->diagnostics[0]->code);
        } finally {
            unlink($temporary . '/src/Caller.php');
            if (is_file($temporary . '/outside.php')) {
                unlink($temporary . '/outside.php');
            }
            unlink($temporary . '/composer.json');
            rmdir($temporary . '/src');
            rmdir($temporary);
        }
    }
}
