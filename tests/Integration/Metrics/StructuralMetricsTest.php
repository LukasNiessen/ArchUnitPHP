<?php

declare(strict_types=1);

namespace ArchUnitPHP\Tests\Integration\Metrics;

use ArchUnitPHP\ArchUnit;
use ArchUnitPHP\Common\Error\SourceError;
use ArchUnitPHP\Metrics\MetricScope;
use ArchUnitPHP\Metrics\MetricSubject;
use ArchUnitPHP\Metrics\StructuralMetric;
use PHPUnit\Framework\TestCase;

final class StructuralMetricsTest extends TestCase
{
    public function testProjectCountsAllSupportedPhpStructure(): void
    {
        $selection = ArchUnit::metrics(dirname(__DIR__, 2) . '/Fixtures/Metrics');
        $expected = [
            'file-count' => 7, 'namespace-count' => 3, 'named-type-count' => 5, 'class-count' => 2,
            'abstract-class-count' => 0, 'interface-count' => 1, 'trait-count' => 1, 'enum-count' => 1,
            'anonymous-class-count' => 1,
            'function-count' => 3, 'closure-count' => 3, 'method-count' => 6, 'property-count' => 5,
            'property-hook-count' => 0, 'conditional-type-count' => 1, 'conditional-function-count' => 1,
        ];
        foreach (StructuralMetric::cases() as $metric) {
            $results = $selection->metric($metric)->results();
            self::assertCount(1, $results);
            self::assertSame(MetricScope::Project, $results[0]->subject->scope);
            self::assertSame($expected[$metric->value], $results[0]->measurement->value, $metric->value);
            self::assertTrue($results[0]->measurement->isAvailable());
            self::assertSame('structure.' . $metric->value, $results[0]->metric->id);
        }
        self::assertNotEmpty($selection->metric(StructuralMetric::ClassCount)->results()[0]->subject->diagnostics);
    }

    public function testFileAndTypeScopeDistinguishAnonymousMembersFromNamedTypeMembers(): void
    {
        $selection = ArchUnit::metrics(dirname(__DIR__, 2) . '/Fixtures/Metrics');
        $file = $selection->forFiles()->inFile('src/Sample.php')->metric(StructuralMetric::MethodCount)->results();
        self::assertCount(1, $file);
        self::assertSame(3, $file[0]->measurement->value);
        self::assertSame(4, $file[0]->subject->count(StructuralMetric::PropertyCount));
        self::assertSame(1, $file[0]->subject->count(StructuralMetric::AnonymousClassCount));

        $type = $selection->forTypes()->withName('FixtureMetrics\\Sample')
            ->metric(StructuralMetric::MethodCount)->results();
        self::assertCount(1, $type);
        self::assertSame(2, $type[0]->measurement->value);
        self::assertSame(3, $type[0]->subject->count(StructuralMetric::PropertyCount));
        self::assertSame(2, $type[0]->subject->count(StructuralMetric::ClosureCount));
        self::assertSame(0, $type[0]->subject->count(StructuralMetric::AnonymousClassCount));
        self::assertSame(0, $type[0]->subject->count(StructuralMetric::TraitCount));
    }

    public function testNamespaceMetricsIncludeEmptyDeclarationsAndGlobalCode(): void
    {
        $selection = ArchUnit::metrics(dirname(__DIR__, 2) . '/Fixtures/Namespaces')->forNamespaces();
        $results = $selection->metric(StructuralMetric::NamedTypeCount)->results();
        $subjects = array_map(static fn ($result): MetricSubject => $result->subject, $results);
        self::assertSame([
            '<global>', 'FixtureNS\\Api\\Nested', 'FixtureNS\\Domain', 'FixtureNS\\Utility',
            'FixtureNS\\Utility\\Nested',
        ], array_map(static fn (MetricSubject $subject): string => $subject->name, $subjects));
        self::assertSame(2, $results[2]->measurement->value);
        self::assertSame(0, $results[3]->measurement->value);
        self::assertSame(1, $results[3]->subject->count(StructuralMetric::NamespaceCount));
        self::assertSame(['OnlyNamespace.php'], $results[3]->subject->files);
    }

    public function testAmbiguousNamedTypeMeasurementIsExplicitlyUnavailable(): void
    {
        $results = ArchUnit::metrics(dirname(__DIR__, 2) . '/Fixtures/Autoload')->forTypes()
            ->withName('Fixture\\Psr\\Thing')->metric(StructuralMetric::MethodCount)->results();
        self::assertCount(1, $results);
        self::assertFalse($results[0]->measurement->isAvailable());
        self::assertNull($results[0]->measurement->value);
        self::assertSame('The named type has ambiguous or duplicate declarations.', $results[0]->measurement->reason);
        self::assertNotEmpty($results[0]->subject->diagnostics);
    }

    public function testPropertiesWithMultipleNamesAndPhp84HooksAreCountedWithoutExecution(): void
    {
        $temporary = tempnam(sys_get_temp_dir(), 'archunitphp');
        self::assertIsString($temporary);
        unlink($temporary);
        mkdir($temporary);
        file_put_contents($temporary . '/composer.json', '{}');
        file_put_contents($temporary . '/Hooked.php', <<<'PHP'
            <?php
            class Hooked {
                public int $first, $second;
                public string $value { get => 'value'; }
            }
            PHP);
        try {
            $result = ArchUnit::metrics($temporary)->forTypes()->metric(StructuralMetric::PropertyHookCount)->results();
            self::assertCount(1, $result);
            self::assertSame(1, $result[0]->measurement->value);
            self::assertSame(3, $result[0]->subject->count(StructuralMetric::PropertyCount));
            self::assertSame(0, $result[0]->subject->count(StructuralMetric::ClosureCount));
            file_put_contents($temporary . '/Hooked.php', '<?php class Broken {');
            $this->expectException(SourceError::class);
            ArchUnit::metrics($temporary)->metric(StructuralMetric::ClassCount)->results();
        } finally {
            unlink($temporary . '/Hooked.php');
            unlink($temporary . '/composer.json');
            rmdir($temporary);
        }
    }
}
