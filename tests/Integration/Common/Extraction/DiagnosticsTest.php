<?php

declare(strict_types=1);

namespace ArchUnitPHP\Tests\Integration\Common\Extraction;

use ArchUnitPHP\ArchUnit;
use ArchUnitPHP\Common\Error\AnalysisDiagnostic;
use ArchUnitPHP\Common\Error\DiagnosticCode;
use ArchUnitPHP\Common\Error\IncompleteAnalysis;
use ArchUnitPHP\Common\Error\SourceError;
use ArchUnitPHP\Common\Extraction\ProjectAnalyzer;
use ArchUnitPHP\Common\FluentApi\CheckOptions;
use ArchUnitPHP\Common\FluentApi\ExtractionStrictness;
use ArchUnitPHP\Common\Logging\CheckLogger;
use PHPUnit\Framework\TestCase;

final class DiagnosticsTest extends TestCase
{
    public function testDynamicReferencesCannotCreateAnApparentPassingCheck(): void
    {
        $root = dirname(__DIR__, 3) . '/Fixtures/Dynamic';
        $analysis = (new ProjectAnalyzer())->analyze($root);
        self::assertSame(
            [DiagnosticCode::DynamicClass, DiagnosticCode::DynamicCall],
            array_map(static fn (AnalysisDiagnostic $item): DiagnosticCode => $item->code, $analysis->diagnostics),
        );
        self::assertSame(11, $analysis->diagnostics[0]->location->line);
        self::assertSame('src/Caller.php', $analysis->diagnostics[0]->location->path);

        $logger = new class implements CheckLogger {
            /** @var list<array<string, bool|int|string|null>> */
            public array $events = [];

            /** @param array<string, bool|int|string|null> $context */
            public function log(string $event, array $context = []): void
            {
                $this->events[] = $context;
            }
        };
        $rule = ArchUnit::projectFiles($root)->shouldNot()->dependOnFiles()->inFolder('nowhere');
        self::assertSame([], $rule->check(new CheckOptions(
            logger: $logger,
            strictness: ExtractionStrictness::Permissive,
        )));
        self::assertSame(['dynamic-class', 'dynamic-call'], array_column($logger->events, 'code'));

        try {
            $rule->check(new CheckOptions(strictness: ExtractionStrictness::Diagnostic));
            self::fail('A diagnostic-mode pass requires complete relevant dependency evidence.');
        } catch (IncompleteAnalysis $error) {
            self::assertCount(2, $error->diagnostics);
            self::assertSame('src/Caller.php', $error->sourcePath);
        }

        $this->expectException(IncompleteAnalysis::class);
        $rule->check();
    }

    public function testDiagnosticModePreservesProvenViolationsAndStrictModeRequiresCompleteness(): void
    {
        $root = dirname(__DIR__, 3) . '/Fixtures/Includes';
        $rule = ArchUnit::projectFiles($root)->inFile('src/Caller.php')
            ->shouldNot()->dependOnFiles()->inFile('src/Target.php');

        self::assertCount(1, $rule->check(new CheckOptions(strictness: ExtractionStrictness::Diagnostic)));
        $this->expectException(IncompleteAnalysis::class);
        $rule->check();
    }

    public function testMalformedSelectedFilesAreTechnicalErrorsInEveryMode(): void
    {
        $temporary = tempnam(sys_get_temp_dir(), 'archunitphp');
        self::assertIsString($temporary);
        unlink($temporary);
        mkdir($temporary);
        file_put_contents($temporary . '/composer.json', '{}');
        file_put_contents($temporary . '/Broken.php', '<?php class Broken {');

        try {
            $rule = ArchUnit::projectFiles($temporary)->shouldNot()->dependOnFiles()->inFolder('missing');
            foreach (ExtractionStrictness::cases() as $mode) {
                try {
                    $rule->check(new CheckOptions(strictness: $mode));
                    self::fail('Malformed PHP must prevent a check.');
                } catch (SourceError $error) {
                    self::assertSame('Broken.php', $error->sourcePath);
                    self::assertSame(1, $error->sourceLine);
                }
            }
        } finally {
            unlink($temporary . '/Broken.php');
            unlink($temporary . '/composer.json');
            rmdir($temporary);
        }
    }

    public function testDuplicateDeclarationsAreVisibleEvenWithoutReferences(): void
    {
        $root = dirname(__DIR__, 3) . '/Fixtures/Autoload';
        $analysis = (new ProjectAnalyzer())->analyze($root);
        $duplicates = array_filter(
            $analysis->diagnostics,
            static fn (AnalysisDiagnostic $item): bool => $item->code === DiagnosticCode::DuplicateDeclaration,
        );
        self::assertSame([
            'extras/First/lib/Duplicate.php',
            'extras/Second/lib/Duplicate.php',
            'primary/Thing.php',
            'secondary/Thing.php',
        ], array_values(array_map(static fn (AnalysisDiagnostic $item): string => $item->location->path, $duplicates)));
    }
}
