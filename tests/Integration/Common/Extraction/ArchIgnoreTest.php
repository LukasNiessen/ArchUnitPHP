<?php

declare(strict_types=1);

namespace ArchUnitPHP\Tests\Integration\Common\Extraction;

use ArchUnitPHP\Common\Error\DiagnosticCode;
use ArchUnitPHP\Common\Error\IncompleteAnalysis;
use ArchUnitPHP\Common\Error\SourceError;
use ArchUnitPHP\Common\Extraction\AnalysisOptions;
use ArchUnitPHP\Common\Extraction\DependencyCompleteness;
use ArchUnitPHP\Common\Extraction\GraphCache;
use ArchUnitPHP\Common\Extraction\ProjectAnalyzer;
use ArchUnitPHP\Common\FluentApi\ExtractionStrictness;
use ArchUnitPHP\Common\Source\ProjectLocator;
use PHPUnit\Framework\TestCase;

final class ArchIgnoreTest extends TestCase
{
    private string $root;
    /** @var list<string> */
    private array $files = [];
    /** @var list<string> */
    private array $directories = [];

    protected function setUp(): void
    {
        $temporary = tempnam(sys_get_temp_dir(), 'archunitphp');
        self::assertIsString($temporary);
        unlink($temporary);
        mkdir($temporary);
        $this->root = $temporary;
        $this->write('composer.json', '{"autoload":{"classmap":["src"]}}');
        $this->write('src/Main.php', '<?php class Main {}');
        $this->write('src/generated/Broken.php', '<?php class Broken {');
        $this->write('src/generated/Keep.php', '<?php class Keep {}');
        $this->write('outside.php', '<?php class Outside {}');
        $this->write('vendor/Bad.php', '<?php class VendorBad {');
    }

    public function testExclusionsPrecedeParsingAndNegationsRespectConfiguredRoots(): void
    {
        $this->write('.archignore', "\xEF\xBB\xBF# generated\r\nsrc\\generated\\\r\n"
            . "!src/generated/Keep.php\r\n!outside.php\n!vendor/**\n");
        $analysis = (new ProjectAnalyzer())->analyze($this->root);
        self::assertSame(['src/Main.php', 'src/generated/Keep.php'], $analysis->source->paths());
        self::assertSame([], $analysis->diagnostics);
        $all = (new ProjectLocator())->locate($this->root, ['.']);
        self::assertSame(['outside.php', 'src/Main.php', 'src/generated/Keep.php'], $all->paths());
        $this->write('.archignore', "**/*.php\n!src/Main.php\n!src/generated/Keep.php\nsrc/generated/K?ep.php\n");
        self::assertSame(['src/Main.php'], (new ProjectLocator())->locate($this->root)->paths());
    }

    public function testWorkspaceRulesUseTheirOwnBaseAndOverrideRootRules(): void
    {
        $this->write('.archignore', "**/generated/\npackages/a/src/Keep.php\n");
        foreach (['a', 'b', 'a/nested'] as $package) {
            $prefix = 'packages/' . $package;
            $name = 'workspace/' . str_replace('/', '-', $package);
            $this->write($prefix . '/composer.json', '{"name":"' . $name . '","autoload":{"classmap":["src"]}}');
            $namespace = str_replace('/', '\\', $package);
            $this->write($prefix . '/src/Keep.php', '<?php namespace ' . $namespace . '; class Keep {}');
        }
        $this->write('packages/a/.archignore', "src/\n!src/Keep.php\n");
        $this->write('packages/a/src/Generated.php', '<?php class Unfinished {');
        $this->write('packages/b/.archignore', "src/Keep.php\n");
        $workspace = new AnalysisOptions(workspaceRoots: ['packages/*', 'packages/a/nested']);
        $analyzer = new ProjectAnalyzer();
        $cache = new GraphCache();
        $analysis = $analyzer->analyze($this->root, $workspace, $cache);
        self::assertSame([
            'packages/a/nested/src/Keep.php', 'packages/a/src/Keep.php', 'src/Main.php',
        ], $analysis->source->paths());
        self::assertSame([], $analysis->diagnostics);
        $this->write('packages/b/.archignore', "!src/Keep.php\n../escape.php\n");
        $updated = $analyzer->analyze($this->root, $workspace, $cache);
        self::assertContains('packages/b/src/Keep.php', $updated->source->paths());
        self::assertSame('packages/b/.archignore', $updated->diagnostics[0]->location->path);
        self::assertSame(2, $updated->diagnostics[0]->location->line);
    }

    public function testInvalidRulesAreDiagnosedAndCannotEscapeTheProject(): void
    {
        $this->write('.archignore', "src/generated/\n../outside.php\nC:\\outside.php\n/absolute\n!\n\xFF\n");
        $analysis = (new ProjectAnalyzer())->analyze($this->root);
        self::assertSame(['src/Main.php'], $analysis->source->paths());
        self::assertCount(5, $analysis->diagnostics);
        foreach ($analysis->diagnostics as $index => $diagnostic) {
            self::assertSame(DiagnosticCode::InvalidArchignorePattern, $diagnostic->code);
            self::assertSame('.archignore', $diagnostic->location->path);
            self::assertSame($index + 2, $diagnostic->location->line);
        }
        DependencyCompleteness::requireKnown($analysis, [], ExtractionStrictness::Permissive, false);
        $this->expectException(IncompleteAnalysis::class);
        DependencyCompleteness::requireKnown($analysis, [], ExtractionStrictness::Strict, false);
    }

    public function testIgnoreChangesIncludingUnchangedMembershipInvalidateTheCache(): void
    {
        $this->write('.archignore', "src/generated/\n");
        $analyzer = new ProjectAnalyzer();
        $cache = new GraphCache();
        $first = $analyzer->analyze($this->root, cache: $cache);
        self::assertSame($first, $analyzer->analyze($this->root, cache: $cache));
        $this->write('.archignore', "# Changed comment\nsrc/generated/\n");
        $second = $analyzer->analyze($this->root, cache: $cache);
        self::assertNotSame($first, $second);
        self::assertSame($first->source->paths(), $second->source->paths());
        $this->write('.archignore', "src/generated/\n!src/generated/Keep.php\n");
        self::assertSame(['src/Main.php', 'src/generated/Keep.php'], $analyzer->analyze(
            $this->root,
            cache: $cache,
        )->source->paths());
        unlink($this->root . '/.archignore');
        $this->expectException(SourceError::class);
        $analyzer->analyze($this->root, cache: $cache);
    }

    public function testSymlinkCannotBeIncludedByNegationOrUsedAsIgnoreConfiguration(): void
    {
        $this->write('.archignore', "src/generated/\n!src/Linked.php\n");
        $link = $this->root . '/src/Linked.php';
        $linked = @symlink($this->root . '/outside.php', $link);
        if ($linked) {
            $this->files[] = 'src/Linked.php';
        }
        self::assertSame(['src/Main.php'], (new ProjectLocator())->locate($this->root)->paths());
        if ($linked) {
            unlink($this->root . '/.archignore');
            self::assertTrue(symlink($this->root . '/outside.php', $this->root . '/.archignore'));
            $this->expectException(SourceError::class);
            (new ProjectLocator())->locate($this->root);
        }
    }

    private function write(string $path, string $contents): void
    {
        $parent = dirname($path);
        $segments = explode('/', $parent);
        $directory = '';
        foreach ($segments as $segment) {
            $directory = $directory === '' ? $segment : $directory . '/' . $segment;
            if (!is_dir($this->root . '/' . $directory)) {
                mkdir($this->root . '/' . $directory);
                $this->directories[] = $directory;
            }
        }
        $this->files[] = $path;
        file_put_contents($this->root . '/' . $path, $contents);
    }

    protected function tearDown(): void
    {
        foreach (array_unique($this->files) as $path) {
            $absolute = $this->root . '/' . $path;
            if (is_file($absolute) || is_link($absolute)) {
                unlink($absolute);
            }
        }
        foreach (array_reverse($this->directories) as $directory) {
            rmdir($this->root . '/' . $directory);
        }
        rmdir($this->root);
    }
}
