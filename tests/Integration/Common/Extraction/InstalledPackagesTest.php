<?php

declare(strict_types=1);

namespace ArchUnitPHP\Tests\Integration\Common\Extraction;

use ArchUnitPHP\ArchUnit;
use ArchUnitPHP\Common\Error\DiagnosticCode;
use ArchUnitPHP\Common\Error\IncompleteAnalysis;
use ArchUnitPHP\Common\Extraction\AnalysisOptions;
use ArchUnitPHP\Common\Extraction\ProjectAnalysis;
use ArchUnitPHP\Common\Extraction\ProjectAnalyzer;
use ArchUnitPHP\Common\FluentApi\CheckOptions;
use ArchUnitPHP\Common\FluentApi\ExtractionStrictness;
use ArchUnitPHP\Common\Projection\TargetKind;
use FilesystemIterator;
use PHPUnit\Framework\TestCase;
use RecursiveDirectoryIterator;
use RecursiveIteratorIterator;
use SplFileInfo;

final class InstalledPackagesTest extends TestCase
{
    public function testLookupsParseOnlyTheVendorFilesTheyNeed(): void
    {
        // Each package also ships a file with a syntax error that no lookup needs. Parsing whole
        // packages, including the require-dev package with includeDev: false, used to abort here.
        $root = dirname(__DIR__, 3) . '/Fixtures/LazyVendor';
        $expected = [
            'Dev\\Hidden' => 'example/dev-tool',
            'Legacy\\Mapped' => 'example/runtime',
            'Runtime\\Client' => 'example/runtime',
            'Runtime\\helper' => 'example/runtime',
        ];
        foreach ([true, false] as $includeDev) {
            $analysis = (new ProjectAnalyzer())->analyze($root, new AnalysisOptions(includeDev: $includeDev));
            self::assertSame($expected, self::owners($analysis));
            self::assertSame([], $analysis->diagnostics);
        }
    }

    public function testFilesThatResolutionOnlyScannedStillInvalidateTheAnalysis(): void
    {
        $root = self::copy(dirname(__DIR__, 3) . '/Fixtures/LazyVendor');
        try {
            $context = ArchUnit::projectFiles($root)->project;
            $first = $context->analyze();
            self::assertSame('example/runtime', self::owners($first)['Legacy\\Mapped']);
            self::assertSame($first, $context->analyze());

            // The classmap scan read this file as text. A second declaration makes the lookup ambiguous.
            $unrelated = $root . '/vendor/example/runtime/legacy/Unrelated.php';
            file_put_contents($unrelated, "<?php\n\nnamespace Legacy;\n\nclass Mapped\n{\n}\n");
            $changed = $context->analyze();
            self::assertNotSame($first, $changed);
            self::assertArrayNotHasKey('Legacy\\Mapped', self::owners($changed));
            self::assertSame('example/runtime', self::owners($changed)['Runtime\\Client']);
        } finally {
            self::remove($root);
        }
    }

    public function testAutoloadFoldersThatAPackageDoesNotShipLeaveOnlyTheirLookupsUnresolved(): void
    {
        // example/stale maps Stale\\ and a classmap to folders that its distribution does not contain,
        // as laravel/pint does. Locating the package used to fail every check with MissingSourceRoot.
        $root = dirname(__DIR__, 3) . '/Fixtures/MissingVendorRoots';
        $analysis = (new ProjectAnalyzer())->analyze($root);
        self::assertSame(['Shipped\\Present' => 'example/stale'], self::owners($analysis));
        self::assertNotSame([], $analysis->diagnostics);
        foreach ($analysis->diagnostics as $diagnostic) {
            self::assertSame(DiagnosticCode::UnresolvedSymbol, $diagnostic->code);
            self::assertSame('src/Service.php', $diagnostic->location->path);
            self::assertSame('Stale\\Gone', $diagnostic->detail);
        }

        $plain = ArchUnit::files($root)->inFile('src/Plain.php')
            ->shouldNot()->dependOnExternalModules()->matching('example/stale');
        self::assertCount(1, $plain->check());
        $service = ArchUnit::files($root)->inFile('src/Service.php')
            ->shouldNot()->dependOnExternalModules()->matching('example/stale');
        self::assertCount(1, $service->check(new CheckOptions(strictness: ExtractionStrictness::Permissive)));
        $this->expectException(IncompleteAnalysis::class);
        $service->check();
    }

    public function testAddingAFolderThatAPackageDeclaredInvalidatesTheAnalysis(): void
    {
        $root = self::copy(dirname(__DIR__, 3) . '/Fixtures/MissingVendorRoots');
        try {
            $context = ArchUnit::projectFiles($root)->project;
            $first = $context->analyze();
            self::assertArrayNotHasKey('Stale\\Gone', self::owners($first));

            $folder = $root . '/vendor/example/stale/missing';
            mkdir($folder);
            file_put_contents($folder . '/Gone.php', "<?php\n\nnamespace Stale;\n\nclass Gone\n{\n}\n");
            $changed = $context->analyze();
            self::assertNotSame($first, $changed);
            self::assertSame('example/stale', self::owners($changed)['Stale\\Gone']);
            self::assertSame([], $changed->diagnostics);
        } finally {
            self::remove($root);
        }
    }

    /** @return array<string, string> Referenced symbol to owning Composer package. */
    private static function owners(ProjectAnalysis $analysis): array
    {
        $owners = [];
        foreach ($analysis->graph as $edge) {
            if ($edge->targetKind !== TargetKind::ComposerPackage) {
                continue;
            }
            foreach ($edge->evidence as $evidence) {
                self::assertIsString($evidence->symbol);
                $owners[$evidence->symbol] = $edge->target;
            }
        }
        ksort($owners, SORT_STRING);

        return $owners;
    }

    private static function copy(string $source): string
    {
        $target = tempnam(sys_get_temp_dir(), 'archunitphp');
        self::assertIsString($target);
        unlink($target);
        mkdir($target);
        $items = new RecursiveIteratorIterator(
            new RecursiveDirectoryIterator($source, FilesystemIterator::SKIP_DOTS),
            RecursiveIteratorIterator::SELF_FIRST,
        );
        foreach ($items as $item) {
            self::assertInstanceOf(SplFileInfo::class, $item);
            $path = $target . substr($item->getPathname(), strlen($source));
            if ($item->isDir()) {
                mkdir($path);
            } else {
                copy($item->getPathname(), $path);
            }
        }

        return $target;
    }

    private static function remove(string $directory): void
    {
        $items = new RecursiveIteratorIterator(
            new RecursiveDirectoryIterator($directory, FilesystemIterator::SKIP_DOTS),
            RecursiveIteratorIterator::CHILD_FIRST,
        );
        foreach ($items as $item) {
            self::assertInstanceOf(SplFileInfo::class, $item);
            if ($item->isDir()) {
                rmdir($item->getPathname());
            } else {
                unlink($item->getPathname());
            }
        }
        rmdir($directory);
    }
}
