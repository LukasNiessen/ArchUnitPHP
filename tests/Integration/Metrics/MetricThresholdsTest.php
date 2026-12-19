<?php

declare(strict_types=1);

namespace ArchUnitPHP\Tests\Integration\Metrics;

use ArchUnitPHP\ArchUnit;
use ArchUnitPHP\Common\Assertion\EmptyTestViolation;
use ArchUnitPHP\Common\Error\UserError;
use ArchUnitPHP\Common\FluentApi\CheckOptions;
use ArchUnitPHP\Common\FluentApi\RuleMood;
use ArchUnitPHP\Metrics\CohesionMetric;
use ArchUnitPHP\Metrics\CustomMetricError;
use ArchUnitPHP\Metrics\MetricComparison;
use ArchUnitPHP\Metrics\MetricDefinition;
use ArchUnitPHP\Metrics\MetricScope;
use ArchUnitPHP\Metrics\MetricViolation;
use ArchUnitPHP\Metrics\StructuralMetric;
use ArchUnitPHP\Testing\ViolationFormatter;
use PHPUnit\Framework\TestCase;

final class MetricThresholdsTest extends TestCase
{
    public function testEveryNumericVerbSupportsBothMoodsAndExactBoundaries(): void
    {
        $metric = ArchUnit::metrics(dirname(__DIR__, 2) . '/Fixtures/Layers')->metric(StructuralMetric::FileCount);
        $should = $metric->should();
        $shouldNot = $metric->shouldNot();
        $accepted = [
            [$should->beBelow(5), $shouldNot->beBelow(5)],
            [$should->beAbove(3), $shouldNot->beAbove(3)],
            [$should->be(4.0), $shouldNot->be(4.0)],
            [$should->beBelowOrEqual(4), $shouldNot->beBelowOrEqual(4)],
            [$should->beAboveOrEqual(4), $shouldNot->beAboveOrEqual(4)],
        ];
        foreach ($accepted as [$passing, $failing]) {
            self::assertSame([], $passing->check());
            self::assertCount(1, $failing->check());
        }
        $rejected = [
            [$should->beBelow(4), $shouldNot->beBelow(4)],
            [$should->beAbove(4), $shouldNot->beAbove(4)],
            [$should->be(5), $shouldNot->be(5)],
            [$should->beBelowOrEqual(3), $shouldNot->beBelowOrEqual(3)],
            [$should->beAboveOrEqual(5), $shouldNot->beAboveOrEqual(5)],
        ];
        foreach ($rejected as [$failing, $passing]) {
            self::assertCount(1, $failing->check());
            self::assertSame([], $passing->check());
        }
    }

    public function testViolationRetainsActualExpectedScopeAndFormatting(): void
    {
        $metric = ArchUnit::metrics(dirname(__DIR__, 2) . '/Fixtures/Layers')->forFiles()
            ->inFile('src/Api/Endpoint.php')->metric(StructuralMetric::MethodCount);
        $violations = $metric->should()->beBelow(1)->check();
        self::assertCount(1, $violations);
        self::assertInstanceOf(MetricViolation::class, $violations[0]);
        $violation = $violations[0];
        self::assertSame('structure.method-count', $violation->metric->id);
        self::assertSame(1, $violation->actual->value);
        self::assertSame(1, $violation->expected);
        self::assertSame(MetricComparison::Below, $violation->comparison);
        self::assertSame(RuleMood::Should, $violation->mood);
        self::assertSame(MetricScope::File, $violation->scope);
        self::assertSame('src/Api/Endpoint.php', $violation->location?->path);
        self::assertSame(1, $violation->jsonSerialize()['facts']['actual']);
        self::assertStringContainsString(
            'Metric Methods for src/Api/Endpoint.php measured 1 and should be below 1.',
            ViolationFormatter::format($violations),
        );
    }

    public function testPredicatesCanEvaluateCustomMeasurementsAndInvertTheirMood(): void
    {
        $query = ArchUnit::metrics(dirname(__DIR__, 2) . '/Fixtures/Layers')->customMetric(
            new MetricDefinition('custom.even', 'Even value', 'Example measurement', 'count'),
            static fn (): int => 8,
        );
        $even = static fn (int|float $value): bool => fmod($value, 2.0) === 0.0;
        self::assertSame([], $query->should()->satisfy($even, 'be divisible by two')->check());
        $violations = $query->shouldNot()->satisfy($even, 'be divisible by two')->check();
        self::assertCount(1, $violations);
        self::assertInstanceOf(MetricViolation::class, $violations[0]);
        self::assertSame(MetricComparison::Predicate, $violations[0]->comparison);
        self::assertSame('be divisible by two', $violations[0]->expected);
        self::assertSame(RuleMood::ShouldNot, $violations[0]->mood);
        $this->expectException(CustomMetricError::class);
        $query->should()->satisfy(static fn (): string => 'yes', 'invalid predicate')->check();
    }

    public function testUnavailableMetricsFailBothMoodsAndDoNotInvokePredicates(): void
    {
        $query = ArchUnit::metrics(dirname(__DIR__, 2) . '/Fixtures/Layers')->metric(CohesionMetric::ChidamberKemerer);
        $predicate = static fn () => throw new \LogicException('Unavailable inputs must not evaluate predicates.');
        foreach ([$query->should()->beBelow(2), $query->shouldNot()->satisfy($predicate, 'any value')] as $rule) {
            $violations = $rule->check(new CheckOptions(allowEmptyTests: true));
            self::assertCount(1, $violations);
            self::assertInstanceOf(MetricViolation::class, $violations[0]);
            self::assertSame('metric-unavailable', $violations[0]->kind());
            self::assertNull($violations[0]->actual->value);
            self::assertNotNull($violations[0]->actual->reason);
        }
    }

    public function testEmptyMetricSelectionsAndNonFiniteThresholdsUseSharedContracts(): void
    {
        $query = ArchUnit::metrics(dirname(__DIR__, 2) . '/Fixtures/Layers')->forTypes()
            ->withName('Missing')->metric(StructuralMetric::MethodCount);
        $rule = $query->should()->beBelow(10);
        self::assertInstanceOf(EmptyTestViolation::class, $rule->check()[0]);
        self::assertSame([], $rule->check(new CheckOptions(allowEmptyTests: true)));
        $this->expectException(UserError::class);
        $query->should()->beAbove(INF);
    }
}
