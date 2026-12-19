<?php

declare(strict_types=1);

namespace ArchUnitPHP\Tests\Integration;

use ArchUnitPHP\ArchUnit;
use ArchUnitPHP\Common\Assertion\EmptyTestViolation;
use ArchUnitPHP\Common\FluentApi\CheckOptions;
use ArchUnitPHP\Files\Assertion\ExternalDependencyViolation;
use ArchUnitPHP\Files\Assertion\FileDependencyViolation;
use ArchUnitPHP\Layers\LayerSelector;
use ArchUnitPHP\Metrics\StructuralMetric;
use ArchUnitPHP\Types\TypeKind;
use PHPUnit\Framework\TestCase;

final class SelectorExclusionsTest extends TestCase
{
    public function testFileSubjectsAndObjectsApplyAndOrAndBranchingRules(): void
    {
        $files = ArchUnit::files($this->fixture('Layers'));
        $base = $files->inFolder('src/**');
        $filtered = $base->except('src/Infrastructure')->withName('*.php')->except('Helper.php');
        self::assertCount(3, $base->should()->haveName('Endpoint.php')->check());
        self::assertCount(1, $filtered->should()->haveName('Endpoint.php')->check());

        $objects = $files->inFolder('src/Api')->shouldNot()->dependOnFiles()->inFolder('src/**');
        self::assertCount(2, $objects->check());
        $violations = $objects->except('src/Domain')->check();
        self::assertCount(1, $violations);
        self::assertInstanceOf(FileDependencyViolation::class, $violations[0]);
        self::assertSame('src/Infrastructure/Repository.php', $violations[0]->dependency->targetLabel);
        self::assertSame([], $objects->except('src/Domain', 'src/Infrastructure')->check());
        $empty = $files->except('**')->should()->haveName('*.php');
        self::assertInstanceOf(EmptyTestViolation::class, $empty->check()[0]);
        self::assertSame([], $empty->check(new CheckOptions(allowEmptyTests: true)));
    }

    public function testModuleObjectExclusionsUseTheSameMatcher(): void
    {
        $rule = ArchUnit::files($this->fixture('External'))->shouldNot()->dependOnExternalModules()
            ->matching('php', 'ext-*');
        self::assertCount(2, $rule->check());
        $violations = $rule->except('ext-*')->check();
        self::assertCount(1, $violations);
        self::assertInstanceOf(ExternalDependencyViolation::class, $violations[0]);
        self::assertSame('php', $violations[0]->dependency->target);
    }

    public function testTypeAndNamespaceScopesAndTargetsCanBeExcluded(): void
    {
        $types = ArchUnit::types($this->fixture('Types'));
        $api = $types->withName('FixtureTypes\\Api\\**');
        self::assertCount(1, $api->should()->haveNoCycles()->check());
        self::assertSame([], $api->except('**\\Handler')->should()->haveNoCycles()->check());
        $enums = $types->withName('**\\Handler')->shouldNot()->dependOnTypes()->ofKind(TypeKind::EnumType);
        self::assertCount(1, $enums->check());
        self::assertSame([], $enums->except('enum')->check());

        $namespaces = ArchUnit::namespaces($this->fixture('Namespaces'));
        $selected = $namespaces->withName('FixtureNS\\**');
        self::assertCount(1, $selected->should()->haveNoCycles()->check());
        self::assertSame([], $selected->except('FixtureNS\\Api\\**')->should()->haveNoCycles()->check());
        $namespaceTargets = $namespaces->withName('FixtureNS\\Api\\**')
            ->should()->dependOnNamespaces()->withName('FixtureNS\\**', '<global>');
        self::assertSame([], $namespaceTargets->check());
        self::assertCount(1, $namespaceTargets->except('FixtureNS\\Domain')->check());
    }

    public function testLayersSlicesAndMetricsShareExclusions(): void
    {
        $all = LayerSelector::all()->inPath('src/**');
        $rule = ArchUnit::layers($this->fixture('Layers'))
            ->layer('API', $all->except('src/Domain/**', 'src/Infrastructure/**', 'src/Support/**'))
            ->layer('Domain', LayerSelector::all()->inNamespace('FixtureLayers\\Domain'))
            ->layer('Storage', LayerSelector::all()->withType('FixtureLayers\\Infrastructure\\Repository'))
            ->whereLayer('API')->mayOnlyDependOnLayers('Domain', 'Storage');
        self::assertSame([], $rule->check());

        $slices = ArchUnit::slices($this->fixture('Slices'))->byFolder('src/Modules');
        self::assertCount(1, $slices->shouldNot()->dependOnEachOther()->check());
        self::assertSame([], $slices->withName('**')->except('Orders')->shouldNot()->dependOnEachOther()->check());
        $targets = $slices->withName('Orders')->shouldNot()->dependOnSlices()->withName('**');
        self::assertCount(1, $targets->check());
        self::assertSame([], $targets->except('Billing')->check());

        $metrics = ArchUnit::metrics($this->fixture('Layers'))->forFiles()->withName('src/**');
        self::assertCount(4, $metrics->metric(StructuralMetric::MethodCount)->results());
        self::assertCount(3, $metrics->except('src/Api/**')->metric(StructuralMetric::MethodCount)->results());
    }

    public function testGraphExclusionsPreserveQueryOrderAndPreviousSnapshots(): void
    {
        $query = ArchUnit::graph($this->fixture('Layers'))->collapseToFolders();
        $graph = $query->snapshot();
        self::assertCount(4, $graph->nodes);
        self::assertCount(2, $graph->except('src/Api', 'src/Domain')->nodes);
        self::assertCount(4, $graph->nodes);
        self::assertCount(2, $query->except('src/Infrastructure')->reachableFrom('src/Api')->snapshot()->nodes);
        self::assertCount(2, $query->reachableFrom('src/Api')->excluding('src/Domain')->snapshot()->nodes);
        self::assertCount(4, $query->snapshot()->nodes);
    }

    private function fixture(string $name): string
    {
        return dirname(__DIR__) . '/Fixtures/' . $name;
    }
}
