<?php

declare(strict_types=1);

namespace ArchUnitPHP\Tests\Integration\Common\Logging;

use ArchUnitPHP\ArchUnit;
use ArchUnitPHP\Common\Error\IncompleteAnalysis;
use ArchUnitPHP\Common\Error\SourceError;
use ArchUnitPHP\Common\Error\TechnicalError;
use ArchUnitPHP\Common\FluentApi\CheckOptions;
use ArchUnitPHP\Common\Logging\LogEvent;
use ArchUnitPHP\Common\Logging\LogLevel;
use ArchUnitPHP\Metrics\StructuralMetric;
use Fiber;
use PHPUnit\Framework\TestCase;
use RuntimeException;

final class CheckLoggingTest extends TestCase
{
    public function testColdWarmAndClearedChecksEmitOrderedEventsAndRelativePaths(): void
    {
        $rule = ArchUnit::files($this->fixture('Layers'))->inFolder('src/Api')->should()->haveName('Endpoint.php');
        $cold = new RecordingLogger();
        self::assertSame([], $rule->check(new CheckOptions(
            logger: $cold,
            minimumLogLevel: LogLevel::Debug,
            correlationId: 'cold',
        )));
        self::assertSame([
            'check.started', 'source.discovery.started', 'source.discovery.completed', 'cache.miss',
            'extraction.parse.started', 'extraction.parse.file', 'extraction.parse.file',
            'extraction.parse.file', 'extraction.parse.file', 'extraction.parse.completed',
            'extraction.resolution.started', 'extraction.resolution.completed', 'cache.stored',
            'projection.started', 'projection.completed', 'check.selection', 'check.completed',
        ], $cold->names());
        $paths = [];
        foreach ($cold->events as $entry) {
            self::assertSame('cold', $entry['context']['correlationId']);
            if ($entry['event'] === LogEvent::ParseFile->value) {
                $paths[] = $entry['context']['path'];
                self::assertSame('debug', $entry['context']['level']);
            }
        }
        self::assertSame([
            'src/Api/Endpoint.php', 'src/Domain/Service.php',
            'src/Infrastructure/Repository.php', 'src/Support/Helper.php',
        ], $paths);

        $warm = new RecordingLogger();
        self::assertSame([], $rule->check(new CheckOptions(logger: $warm)));
        self::assertSame([
            'check.started', 'source.discovery.started', 'source.discovery.completed', 'cache.hit',
            'projection.started', 'projection.completed', 'check.selection', 'check.completed',
        ], $warm->names());
        $cleared = new RecordingLogger();
        self::assertSame([], $rule->check(new CheckOptions(logger: $cleared, clearGraphCache: true)));
        self::assertSame('cache.cleared', $cleared->names()[1]);
        self::assertContains('cache.miss', $cleared->names());
        self::assertContains('extraction.parse.started', $cleared->names());
        self::assertNotContains('extraction.parse.file', $cleared->names());
    }

    public function testSilentDefaultAndMinimumLevelFilter(): void
    {
        $rule = ArchUnit::files($this->fixture('Layers'))->should()->haveName('*.php');
        ob_start();
        try {
            self::assertSame([], $rule->check());
        } finally {
            self::assertSame('', ob_get_clean());
        }
        $sink = new RecordingLogger();
        $dynamic = ArchUnit::files($this->fixture('Dynamic'))->shouldNot()->dependOnFiles()->inFolder('missing');
        try {
            $dynamic->check(new CheckOptions(logger: $sink, minimumLogLevel: LogLevel::Warning));
            self::fail('Expected unresolved analysis.');
        } catch (IncompleteAnalysis) {
            self::assertSame(['extraction.diagnostic', 'extraction.diagnostic', 'check.failed'], $sink->names());
            self::assertSame('warning', $sink->events[0]['context']['level']);
            self::assertSame('error', $sink->events[2]['context']['level']);
            self::assertSame(IncompleteAnalysis::class, $sink->events[2]['context']['error']);
        }
    }

    public function testFailuresNeverEmitAbsolutePathsOrSourceTextAndPreserveOriginalErrors(): void
    {
        $temporary = tempnam(sys_get_temp_dir(), 'archunitphp');
        self::assertIsString($temporary);
        unlink($temporary);
        mkdir($temporary);
        file_put_contents($temporary . '/composer.json', '{}');
        file_put_contents($temporary . '/Broken.php', '<?php class PrivateSourceContents {');
        $sink = new RecordingLogger(static function (string $event): void {
            if ($event === LogEvent::CheckFailed->value) {
                throw new RuntimeException('Logging the failure also failed');
            }
        });
        try {
            try {
                ArchUnit::files($temporary)->should()->haveName('*.php')->check(new CheckOptions(
                    logger: $sink,
                    minimumLogLevel: LogLevel::Debug,
                ));
                self::fail('Expected parser failure.');
            } catch (SourceError $error) {
                self::assertSame('Broken.php', $error->sourcePath);
                self::assertContains('check.failed', $sink->names());
                self::assertNotContains('check.completed', $sink->names());
                $log = json_encode($sink->events, JSON_THROW_ON_ERROR | JSON_UNESCAPED_SLASHES);
                self::assertStringNotContainsString(str_replace('\\', '/', $temporary), $log);
                self::assertStringNotContainsString('PrivateSourceContents', $log);
            }
        } finally {
            unlink($temporary . '/Broken.php');
            unlink($temporary . '/composer.json');
            rmdir($temporary);
        }
    }

    public function testLoggerFailureIsAnExplicitTechnicalError(): void
    {
        $original = new RuntimeException('Sink failed');
        $sink = new RecordingLogger(static function (string $event) use ($original): void {
            if ($event === LogEvent::ParseStarted->value) {
                throw $original;
            }
        });
        try {
            ArchUnit::files($this->fixture('Layers'))->should()->haveName('*.php')
                ->check(new CheckOptions(logger: $sink));
            self::fail('Expected logging failure.');
        } catch (TechnicalError $error) {
            self::assertSame($original, $error->getPrevious());
            self::assertContains('check.failed', $sink->names());
        }
    }

    public function testInterleavedChecksHaveIndependentExplicitLogContext(): void
    {
        $sink = new RecordingLogger(static function (string $event): void {
            if ($event === LogEvent::ParseStarted->value) {
                Fiber::suspend();
            }
        });
        $first = ArchUnit::files($this->fixture('Layers'))->should()->haveName('*.php');
        $second = ArchUnit::metrics($this->fixture('Layers'))->metric(StructuralMetric::FileCount)->should()->be(4);
        $a = new Fiber(fn () => $first->check(new CheckOptions(logger: $sink, correlationId: 'files')));
        $b = new Fiber(fn () => $second->check(new CheckOptions(logger: $sink, correlationId: 'metrics')));
        $a->start();
        $b->start();
        self::assertTrue($a->isSuspended());
        self::assertTrue($b->isSuspended());
        $b->resume();
        $a->resume();
        self::assertSame([], $a->getReturn());
        self::assertSame([], $b->getReturn());
        $grouped = [];
        foreach ($sink->events as $entry) {
            $correlation = $entry['context']['correlationId'];
            self::assertIsString($correlation);
            $grouped[$correlation][] = $entry['event'];
        }
        self::assertSame(['files', 'metrics'], array_keys($grouped));
        self::assertSame($grouped['files'], $grouped['metrics']);
        self::assertSame('check.started', $grouped['files'][0]);
        self::assertSame('check.completed', $grouped['metrics'][count($grouped['metrics']) - 1]);
    }

    private function fixture(string $name): string
    {
        return dirname(__DIR__, 3) . '/Fixtures/' . $name;
    }
}
