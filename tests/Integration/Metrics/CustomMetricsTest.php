<?php

declare(strict_types=1);

namespace ArchUnitPHP\Tests\Integration\Metrics;

use ArchUnitPHP\ArchUnit;
use ArchUnitPHP\Metrics\CustomMetricError;
use ArchUnitPHP\Metrics\MetricDefinition;
use ArchUnitPHP\Metrics\MetricScope;
use ArchUnitPHP\Metrics\MetricSubject;
use ArchUnitPHP\Metrics\MetricValue;
use ArchUnitPHP\Metrics\StructuralMetric;
use LogicException;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

final class CustomMetricsTest extends TestCase
{
    public function testCustomFileNamespaceAndTypeMetricsReceiveStableSubjectValues(): void
    {
        $file = ArchUnit::metrics(dirname(__DIR__, 2) . '/Fixtures/Layers')->forFiles()
            ->inFile('src/Api/Endpoint.php')->customMetric(
                $this->definition('source-bytes'),
                static fn (MetricSubject $subject): int => strlen($subject->sourceText($subject->name)),
            )->results()[0];
        self::assertSame(strlen($file->subject->sourceText('src/Api/Endpoint.php')), $file->measurement->value);
        self::assertSame('custom.source-bytes', $file->metric->id);
        self::assertSame(MetricScope::File, $file->subject->scope);
        self::assertCount(2, $file->subject->dependencies);

        $namespace = ArchUnit::metrics(dirname(__DIR__, 2) . '/Fixtures/Namespaces')->forNamespaces()
            ->withName('FixtureNS\\Api\\Nested')->customMetric(
                $this->definition('raw-dependencies'),
                static fn (MetricSubject $subject): MetricValue =>
                    MetricValue::available(count($subject->dependencies)),
            )->results()[0];
        self::assertSame(2, $namespace->measurement->value);
        foreach ($namespace->subject->dependencies as $edge) {
            foreach ($edge->evidence as $item) {
                self::assertSame('FixtureNS\\Api\\Nested', $item->sourceNamespace);
            }
        }

        $type = ArchUnit::metrics(dirname(__DIR__, 2) . '/Fixtures/Cohesion')->forTypes()
            ->withName('**\\Partial')->customMetric(
                $this->definition('method-density'),
                static fn (MetricSubject $subject): float =>
                    $subject->count(StructuralMetric::MethodCount)
                        / (float) $subject->count(StructuralMetric::PropertyCount),
            )->results()[0];
        self::assertEqualsWithDelta(5 / 3, $type->measurement->value ?? -1, 0.000001);
    }

    public function testCallbacksAreLazyAndAllSubjectsUseTheCapturedSourceSnapshot(): void
    {
        $temporary = tempnam(sys_get_temp_dir(), 'archunitphp');
        self::assertIsString($temporary);
        unlink($temporary);
        $calls = 0;
        $query = ArchUnit::metrics($temporary)->forFiles()->customMetric(
            $this->definition('bytes'),
            static function (MetricSubject $subject) use (&$calls, $temporary): int {
                $calls++;
                if ($calls === 1) {
                    file_put_contents($temporary . '/B.php', '<?php // changed contents');
                }

                return strlen($subject->sourceText($subject->name));
            },
        );
        self::assertSame(0, $calls);
        mkdir($temporary);
        file_put_contents($temporary . '/composer.json', '{}');
        file_put_contents($temporary . '/A.php', '<?php');
        file_put_contents($temporary . '/B.php', '<?php');
        try {
            $first = $query->results();
            self::assertSame(2, $calls);
            self::assertSame([5, 5], [$first[0]->measurement->value, $first[1]->measurement->value]);
            $second = $query->results();
            self::assertSame(4, $calls);
            self::assertSame(strlen('<?php // changed contents'), $second[1]->measurement->value);
        } finally {
            unlink($temporary . '/A.php');
            unlink($temporary . '/B.php');
            unlink($temporary . '/composer.json');
            rmdir($temporary);
        }
    }

    public function testExplicitUnavailableResultsAndEmptySelections(): void
    {
        $selection = ArchUnit::metrics(dirname(__DIR__, 2) . '/Fixtures/Layers')->forFiles();
        $unavailable = $selection->inFile('src/Api/Endpoint.php')->customMetric(
            $this->definition('unavailable'),
            static fn (): MetricValue => MetricValue::unavailable('Custom input is incomplete.'),
        )->results()[0];
        self::assertNull($unavailable->measurement->value);
        self::assertSame('Custom input is incomplete.', $unavailable->measurement->reason);
        $empty = $selection->inPath('missing/**')->customMetric(
            $this->definition('empty'),
            static fn () => throw new LogicException('Empty selections never evaluate callbacks.'),
        );
        self::assertSame([], $empty->results());
    }

    #[DataProvider('invalidValues')]
    public function testInvalidCustomResultsNameTheMetricAndSubject(mixed $value): void
    {
        $query = ArchUnit::metrics(dirname(__DIR__, 2) . '/Fixtures/Layers')->forFiles()
            ->inFile('src/Api/Endpoint.php')->customMetric($this->definition('invalid'), static fn () => $value);
        try {
            $query->results();
            self::fail('Expected custom metric validation to fail.');
        } catch (CustomMetricError $error) {
            self::assertSame('custom.invalid', $error->metricId);
            self::assertSame(MetricScope::File, $error->scope);
            self::assertSame('src/Api/Endpoint.php', $error->subjectName);
        }
    }

    public function testCallbackExceptionsPreserveTheOriginalFailure(): void
    {
        $original = new LogicException('broken custom metric');
        $query = ArchUnit::metrics(dirname(__DIR__, 2) . '/Fixtures/Layers')->forFiles()->customMetric(
            $this->definition('throws'),
            static fn () => throw $original,
        );
        try {
            $query->results();
            self::fail('Expected custom metric failure.');
        } catch (CustomMetricError $error) {
            self::assertSame($original, $error->getPrevious());
            self::assertSame('custom.throws', $error->metricId);
        }
    }

    /** @return iterable<string, array{mixed}> */
    public static function invalidValues(): iterable
    {
        yield 'null' => [null];
        yield 'boolean' => [true];
        yield 'numeric string' => ['2'];
        yield 'NaN' => [NAN];
        yield 'positive infinity' => [INF];
        yield 'negative infinity' => [-INF];
    }

    private function definition(string $name): MetricDefinition
    {
        return new MetricDefinition(
            'custom.' . $name,
            'Example custom metric',
            'Measures the selected snapshot.',
            'count',
        );
    }
}
