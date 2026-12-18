<?php

declare(strict_types=1);

namespace ArchUnitPHP\Tests\Integration\Types;

use ArchUnitPHP\ArchUnit;
use ArchUnitPHP\Common\Assertion\CycleViolation;
use ArchUnitPHP\Common\Assertion\EmptyTestViolation;
use ArchUnitPHP\Common\Assertion\ProjectedDependencyViolation;
use ArchUnitPHP\Common\Error\IncompleteAnalysis;
use ArchUnitPHP\Common\FluentApi\CheckOptions;
use ArchUnitPHP\Common\Projection\ImportKind;
use ArchUnitPHP\Types\TypeInfo;
use ArchUnitPHP\Types\TypeKind;
use PHPUnit\Framework\TestCase;

final class TypeRulesTest extends TestCase
{
    public function testSelectsKindsAttributesInheritanceAndImplementation(): void
    {
        $types = ArchUnit::projectTypes(dirname(__DIR__, 2) . '/Fixtures/Types');
        $all = TypeInfo::collect($types->project->analyze());
        $api = $types->inNamespace('FixtureTypes\\Api');
        $handler = $api->ofKind(TypeKind::ClassType)->withAttribute('FixtureTypes\\Support\\Marker')
            ->extending('FixtureTypes\\Support\\Base')->implementing('FixtureTypes\\Contract\\Port')
            ->inFile('src\\Api\\Handler.php');
        self::assertCount(2, $api->selectedTypes($all));
        $selected = $handler->selectedTypes($all);
        self::assertCount(1, $selected);
        self::assertSame('FixtureTypes\\Api\\Handler', $selected[0]->name);
        self::assertSame(['FixtureTypes\\Support\\Marker'], $selected[0]->attributes);
        self::assertSame(['FixtureTypes\\Support\\Base'], $selected[0]->parents);
        self::assertSame(['FixtureTypes\\Contract\\Port'], $selected[0]->interfaces);
        self::assertCount(3, $types->ofKind(TypeKind::EnumType, TypeKind::InterfaceType, TypeKind::TraitType)
            ->selectedTypes($all));
    }

    public function testDependencyRulesUseTypeEndpointsAndOriginalFileEvidence(): void
    {
        $types = ArchUnit::projectTypes(dirname(__DIR__, 2) . '/Fixtures/Types');
        $handler = $types->withName('FixtureTypes\\Api\\Handler');
        $violations = $handler->shouldNot()->dependOnTypes()->ofKind(TypeKind::EnumType)->check();
        self::assertCount(1, $violations);
        self::assertInstanceOf(ProjectedDependencyViolation::class, $violations[0]);
        self::assertSame('FixtureTypes\\Domain\\State', $violations[0]->dependency->targetLabel);
        self::assertSame('src/Api/Handler.php', $violations[0]->location?->path);
        $evidence = $violations[0]->dependency->cumulatedEdges[0];
        self::assertSame([ImportKind::TypeReference], $evidence->importKinds);
        self::assertSame('FixtureTypes\\Api\\Handler', $evidence->evidence[0]->sourceType);
        self::assertSame('FixtureTypes\\Domain\\State', $evidence->evidence[0]->targetType);
        self::assertSame([], $handler->should()->dependOnTypes()->inNamespace('FixtureTypes\\**')->check());
        self::assertSame([], $handler->shouldNot()->dependOnTypes()->inNamespace('Missing')->check());
        $empty = $types->inNamespace('Missing')->should()->dependOnTypes()->inNamespace('FixtureTypes\\**');
        self::assertInstanceOf(EmptyTestViolation::class, $empty->check()[0]);
        self::assertSame([], $empty->check(new CheckOptions(allowEmptyTests: true)));
    }

    public function testBothCycleMoodsCheckOnlyTheSelectedTypes(): void
    {
        $api = ArchUnit::projectTypes(dirname(__DIR__, 2) . '/Fixtures/Types')->inNamespace('FixtureTypes\\Api');
        $violations = $api->should()->haveNoCycles()->check();
        self::assertCount(1, $violations);
        self::assertInstanceOf(CycleViolation::class, $violations[0]);
        self::assertSame([
            'FixtureTypes\\Api\\Handler', 'FixtureTypes\\Api\\Worker', 'FixtureTypes\\Api\\Handler',
        ], $violations[0]->cycle->path);
        self::assertSame([], $api->shouldNot()->haveNoCycles()->check());
        self::assertSame([], $api->withName('**\\Handler')->should()->haveNoCycles()->check());
    }

    public function testDifferentTypesInTheSameFileRemainSeparateGraphNodes(): void
    {
        $temporary = tempnam(sys_get_temp_dir(), 'archunitphp');
        self::assertIsString($temporary);
        unlink($temporary);
        mkdir($temporary);
        file_put_contents($temporary . '/composer.json', '{}');
        file_put_contents(
            $temporary . '/Together.php',
            '<?php class A { function make(): B { return new B(); } } class B {}',
        );
        try {
            $violations = ArchUnit::types($temporary)->withName('A')
                ->shouldNot()->dependOnTypes()->withName('B')->check();
            self::assertCount(1, $violations);
            self::assertInstanceOf(ProjectedDependencyViolation::class, $violations[0]);
            self::assertSame('Together.php', $violations[0]->dependency->cumulatedEdges[0]->source);
            self::assertSame('Together.php', $violations[0]->dependency->cumulatedEdges[0]->target);
        } finally {
            unlink($temporary . '/Together.php');
            unlink($temporary . '/composer.json');
            rmdir($temporary);
        }
    }

    public function testDuplicateTypeDeclarationsPreventAClaimedCompleteCheck(): void
    {
        $rule = ArchUnit::projectTypes(dirname(__DIR__, 2) . '/Fixtures/Autoload')->withName('Fixture\\Psr\\Thing')
            ->should()->haveNoCycles();
        $this->expectException(IncompleteAnalysis::class);
        $rule->check();
    }

    public function testConditionalDeclarationsAreVisibleAndStrictChecksFail(): void
    {
        $temporary = tempnam(sys_get_temp_dir(), 'archunitphp');
        self::assertIsString($temporary);
        unlink($temporary);
        mkdir($temporary);
        file_put_contents($temporary . '/composer.json', '{}');
        file_put_contents($temporary . '/Maybe.php', '<?php if (true) { class Maybe {} }');
        try {
            $types = ArchUnit::types($temporary);
            $selected = TypeInfo::collect($types->project->analyze());
            self::assertCount(1, $selected);
            self::assertTrue($selected[0]->conditional);
            $this->expectException(IncompleteAnalysis::class);
            $types->should()->haveNoCycles()->check();
        } finally {
            unlink($temporary . '/Maybe.php');
            unlink($temporary . '/composer.json');
            rmdir($temporary);
        }
    }
}
