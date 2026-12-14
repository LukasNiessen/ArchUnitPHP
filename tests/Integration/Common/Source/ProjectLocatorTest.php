<?php

declare(strict_types=1);

namespace ArchUnitPHP\Tests\Integration\Common\Source;

use ArchUnitPHP\Common\Error\SourceError;
use ArchUnitPHP\Common\Error\UserError;
use ArchUnitPHP\Common\Source\ProjectLocator;
use PHPUnit\Framework\TestCase;

final class ProjectLocatorTest extends TestCase
{
    public function testDiscoversComposerRootsInStableOrderWithoutLoadingApplication(): void
    {
        $root = dirname(__DIR__, 3) . '/Fixtures/Discovery';
        $locator = new ProjectLocator();
        $project = $locator->locate($root . '/composer.json');

        self::assertSame([
            'application/Order.php',
            'bootstrap.php',
            'legacy/Legacy/Customer.php',
            'spec/OrderSpec.php',
        ], $project->paths());
        self::assertSame(['Fixture\\Spec\\' => ['spec/']], $project->manifest->autoloadDev->psr4);
        self::assertStringContainsString('throw new RuntimeException', $project->read('bootstrap.php'));
        self::assertSame([
            'application/Order.php', 'bootstrap.php', 'legacy/Legacy/Customer.php',
        ], $locator->locate($root, includeDev: false)->paths());

        $wholeProject = $locator->locate($root, ['.']);
        self::assertSame($project->paths(), $wholeProject->paths());
        self::assertSame(['spec/OrderSpec.php'], $locator->locate($root, ['spec\\OrderSpec.php'])->paths());
    }

    public function testFindsProjectUpwardFromCurrentDirectory(): void
    {
        $root = dirname(__DIR__, 3) . '/Fixtures/Discovery';
        $cwd = getcwd();
        self::assertIsString($cwd);

        self::assertTrue(chdir($root . '/application'));
        try {
            self::assertSame(realpath($root), (new ProjectLocator())->locate()->root);
        } finally {
            chdir($cwd);
        }
    }

    public function testExplicitRootDoesNotUseAnAncestorManifest(): void
    {
        $this->expectException(SourceError::class);

        (new ProjectLocator())->locate(dirname(__DIR__, 3) . '/Fixtures/Discovery/application');
    }

    public function testRejectsAnEscapedRoot(): void
    {
        $this->expectException(UserError::class);

        (new ProjectLocator())->locate(dirname(__DIR__, 3) . '/Fixtures/Discovery', ['../Consumer']);
    }

    public function testReportsMissingConfiguredSourcesWithRelativeLocations(): void
    {
        try {
            (new ProjectLocator())->locate(dirname(__DIR__, 3) . '/Fixtures/Discovery', ['src/NotFound.php']);
            self::fail('An explicit missing path should fail discovery.');
        } catch (SourceError $error) {
            self::assertSame('src/NotFound.php', $error->sourcePath);
        }
    }

    public function testDoesNotFollowSymlinksOutOfTheSourceTree(): void
    {
        $temporary = tempnam(sys_get_temp_dir(), 'archunitphp');
        self::assertIsString($temporary);
        unlink($temporary);
        mkdir($temporary);
        $root = $temporary . '/project';
        $external = $temporary . '/external.php';
        mkdir($root);
        file_put_contents($root . '/composer.json', '{}');
        file_put_contents($external, '<?php');
        $link = $root . '/Linked.php';

        try {
            $linked = @symlink($external, $link);
            self::assertSame([], (new ProjectLocator())->locate($root)->paths());
            if ($linked) {
                $this->expectException(SourceError::class);
                (new ProjectLocator())->locate($root, ['Linked.php']);
            }
        } finally {
            if (is_link($link)) {
                unlink($link);
            }
            unlink($external);
            unlink($root . '/composer.json');
            rmdir($root);
            rmdir($temporary);
        }
    }
}
