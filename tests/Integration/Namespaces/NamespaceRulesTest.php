<?php

declare(strict_types=1);

namespace ArchUnitPHP\Tests\Integration\Namespaces;

use ArchUnitPHP\ArchUnit;
use ArchUnitPHP\Common\Assertion\CycleViolation;
use ArchUnitPHP\Common\Assertion\EmptyTestViolation;
use ArchUnitPHP\Common\Assertion\ProjectedDependencyViolation;
use ArchUnitPHP\Common\FluentApi\CheckOptions;
use ArchUnitPHP\Common\Projection\ImportKind;
use ArchUnitPHP\Common\Projection\SymbolProjector;
use ArchUnitPHP\Namespaces\NamespaceInfo;
use PHPUnit\Framework\TestCase;

final class NamespaceRulesTest extends TestCase
{
    public function testSelectsDeclaredAndGlobalNamespacesIncludingEmptyBlocks(): void
    {
        $selection = ArchUnit::projectNamespaces(dirname(__DIR__, 2) . '/Fixtures/Namespaces');
        $all = NamespaceInfo::collect($selection->project->analyze());
        self::assertSame([
            '<global>', 'FixtureNS\\Api\\Nested', 'FixtureNS\\Domain', 'FixtureNS\\Utility',
            'FixtureNS\\Utility\\Nested',
        ], array_map(static fn (NamespaceInfo $namespace): string => $namespace->name, $all));
        self::assertSame(['Global.php', 'Multiple.php'], $all[0]->files);
        self::assertSame(['Multiple.php', 'SameCase.php'], $all[2]->files);
        self::assertCount(3, $selection->inFile('Multiple.php')->selectedNamespaces($all));
        self::assertCount(2, $selection->withName('FixtureNS\\Utility\\**')->selectedNamespaces($all));
    }

    public function testAliasedReferencesAreAttributedToTheirActualNamespace(): void
    {
        $selection = ArchUnit::namespaces(dirname(__DIR__, 2) . '/Fixtures/Namespaces');
        $api = $selection->withName('FixtureNS\\Api\\**');
        $violations = $api->shouldNot()->dependOnNamespaces()->withName('FixtureNS\\Domain')->check();
        self::assertCount(1, $violations);
        self::assertInstanceOf(ProjectedDependencyViolation::class, $violations[0]);
        $edge = $violations[0]->dependency->cumulatedEdges[0];
        self::assertSame('Multiple.php', $edge->source);
        self::assertSame('Multiple.php', $edge->target);
        self::assertContains(ImportKind::FunctionImport, $edge->importKinds);
        self::assertContains(ImportKind::ClassImport, $edge->importKinds);
        foreach ($edge->evidence as $item) {
            self::assertSame('FixtureNS\\Api\\Nested', $item->sourceNamespace);
            self::assertSame('FixtureNS\\Domain', $item->targetNamespace);
        }
        self::assertSame([], $api->should()->dependOnNamespaces()->withName('FixtureNS\\**', '<global>')->check());
        self::assertSame([], $api->shouldNot()->dependOnNamespaces()->withName('Missing')->check());
        $global = $api->shouldNot()->dependOnNamespaces()->withName(NamespaceInfo::GLOBAL)->check();
        self::assertCount(1, $global);
        self::assertInstanceOf(ProjectedDependencyViolation::class, $global[0]);
        self::assertSame('', $global[0]->dependency->cumulatedEdges[0]->evidence[0]->targetNamespace);
    }

    public function testIncludesProjectToAllNamespacesDeclaredInTheTargetFile(): void
    {
        $selection = ArchUnit::namespaces(dirname(__DIR__, 2) . '/Fixtures/Namespaces');
        $graph = SymbolProjector::namespaces($selection->project->analyze());
        $includes = array_values(array_filter(
            $graph->edges,
            static fn ($edge): bool => str_starts_with($edge->targetLabel, 'FixtureNS\\Utility'),
        ));
        self::assertCount(2, $includes);
        foreach ($includes as $edge) {
            self::assertSame('FixtureNS\\Api\\Nested', $edge->sourceLabel);
            self::assertSame('OnlyNamespace.php', $edge->cumulatedEdges[0]->target);
            self::assertSame([ImportKind::Require], $edge->cumulatedEdges[0]->importKinds);
        }
    }

    public function testCyclesAndEmptySelectionsShareTheCommonRuleContract(): void
    {
        $selection = ArchUnit::namespaces(dirname(__DIR__, 2) . '/Fixtures/Namespaces');
        $violations = $selection->should()->haveNoCycles()->check();
        self::assertCount(1, $violations);
        self::assertInstanceOf(CycleViolation::class, $violations[0]);
        self::assertSame([
            'FixtureNS\\Api\\Nested', 'FixtureNS\\Domain', 'FixtureNS\\Api\\Nested',
        ], $violations[0]->cycle->path);
        self::assertSame([], $selection->shouldNot()->haveNoCycles()->check());
        self::assertSame([], $selection->withName('FixtureNS\\Utility\\**')->should()->haveNoCycles()->check());
        $empty = $selection->withName('Missing')->should()->haveNoCycles();
        self::assertInstanceOf(EmptyTestViolation::class, $empty->check()[0]);
        self::assertSame([], $empty->check(new CheckOptions(allowEmptyTests: true)));
    }
}
