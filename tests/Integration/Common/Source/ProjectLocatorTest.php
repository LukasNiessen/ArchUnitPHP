<?php

declare(strict_types=1);

namespace ArchUnitPHP\Tests\Integration\Common\Source;

use ArchUnitPHP\Common\Error\MissingSourceRoot;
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
        } catch (MissingSourceRoot $error) {
            self::assertSame('src/NotFound.php', $error->sourcePath);
            self::assertNull($error->manifestPath);
            self::assertSame('sourceRoots', $error->section);
            self::assertStringNotContainsString('includeDev', $error->getMessage());
        }
    }

    public function testPackagedProjectsIdentifyTheManifestAndDevelopmentRoot(): void
    {
        $root = dirname(__DIR__, 3) . '/Fixtures/Distribution';
        $locator = new ProjectLocator();
        foreach (['', 'package/'] as $prefix) {
            $project = $prefix === '' ? $root . '/package' : $root;
            $workspaces = $prefix === '' ? null : ['package'];
            try {
                $locator->locate($project, workspaceRoots: $workspaces);
                self::fail('A missing development root should fail default discovery.');
            } catch (MissingSourceRoot $error) {
                self::assertSame($prefix . 'tests', $error->sourcePath);
                self::assertSame($prefix . 'composer.json', $error->manifestPath);
                self::assertSame('autoload-dev', $error->section);
                foreach ([$prefix . 'tests', $prefix . 'composer.json', 'autoload-dev', 'includeDev: false'] as $part) {
                    self::assertStringContainsString($part, $error->getMessage());
                }
                self::assertStringNotContainsString($root, $error->getMessage());
            }
            $source = $locator->locate($project, includeDev: false, workspaceRoots: $workspaces);
            self::assertContains($prefix . 'src/Widget.php', $source->paths());
        }
    }

    public function testMissingProductionPathsCannotBeSkippedByChangingDevelopmentOptions(): void
    {
        foreach ([true, false] as $dev) {
            try {
                (new ProjectLocator())->locate(dirname(__DIR__, 3) . '/Fixtures/Distribution/broken', includeDev: $dev);
                self::fail('Missing classmap prefix must prevent discovery.');
            } catch (MissingSourceRoot $error) {
                self::assertSame('missing', $error->sourcePath);
                self::assertSame('autoload', $error->section);
                self::assertSame('composer.json', $error->manifestPath);
                self::assertStringNotContainsString('includeDev', $error->getMessage());
            }
        }
    }

    public function testInstalledPackageDiscoveryCanSkipMissingAutoloadPathsButNotExplicitRoots(): void
    {
        $locator = new ProjectLocator(skipMissingAutoloadPaths: true);
        $root = dirname(__DIR__, 3) . '/Fixtures/Distribution';
        self::assertSame([], $locator->locate($root . '/broken')->paths());
        self::assertSame(['src/Widget.php'], $locator->locate($root . '/package')->paths());

        $this->expectException(MissingSourceRoot::class);
        $locator->locate(dirname(__DIR__, 3) . '/Fixtures/Discovery', ['src/NotFound.php']);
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
