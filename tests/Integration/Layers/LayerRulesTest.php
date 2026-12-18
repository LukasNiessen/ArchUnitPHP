<?php

declare(strict_types=1);

namespace ArchUnitPHP\Tests\Integration\Layers;

use ArchUnitPHP\ArchUnit;
use ArchUnitPHP\Common\Assertion\ProjectedDependencyViolation;
use ArchUnitPHP\Common\Error\UserError;
use ArchUnitPHP\Common\FluentApi\CheckOptions;
use ArchUnitPHP\Common\FluentApi\RuleMood;
use ArchUnitPHP\Common\Projection\ImportKind;
use ArchUnitPHP\Layers\EmptyLayerViolation;
use ArchUnitPHP\Layers\LayerArchitecture;
use ArchUnitPHP\Layers\LayerSelector;
use ArchUnitPHP\Testing\ViolationFormatter;
use PHPUnit\Framework\TestCase;

final class LayerRulesTest extends TestCase
{
    private function architecture(): LayerArchitecture
    {
        return ArchUnit::layers(dirname(__DIR__, 2) . '/Fixtures/Layers')
            ->layer('API', LayerSelector::all()->inFolder('src/Api/**'))
            ->layer('Domain', LayerSelector::all()->inNamespace('FixtureLayers\\Domain'))
            ->layer('Storage', LayerSelector::all()->withType('FixtureLayers\\Infrastructure\\Repository'));
    }

    public function testPoliciesShareEvidenceAndBuildersCanBeBranched(): void
    {
        $architecture = $this->architecture();
        $correct = $architecture->whereLayer('API')->mayOnlyDependOnLayers('Domain', 'Storage')
            ->whereLayer('Storage')->mayOnlyDependOnLayers('Domain')
            ->whereLayer('Domain')->mayOnlyDependOnLayers();
        self::assertSame([], $correct->check());

        $invalid = $architecture->whereLayer('API')->mayOnlyDependOnLayers('Domain')->check();
        self::assertCount(1, $invalid);
        self::assertInstanceOf(ProjectedDependencyViolation::class, $invalid[0]);
        self::assertSame('API', $invalid[0]->dependency->sourceLabel);
        self::assertSame('Storage', $invalid[0]->dependency->targetLabel);
        self::assertSame('src/Api/Endpoint.php', $invalid[0]->location?->path);
        self::assertSame(
            [ImportKind::ClassImport, ImportKind::TypeReference],
            $invalid[0]->dependency->cumulatedEdges[0]->importKinds,
        );

        $forbidden = $correct->whereLayer('API')->mayNotDependOnLayers('Storage')->check();
        self::assertCount(1, $forbidden);
        self::assertInstanceOf(ProjectedDependencyViolation::class, $forbidden[0]);
        self::assertSame(RuleMood::ShouldNot, $forbidden[0]->mood);
        self::assertSame([], $correct->whereLayer('Storage')->mayNotDependOnLayers('API')->check());
        self::assertSame([], $correct->check());
    }

    public function testEmptyLayerHasItsOwnDataAndCanBeExplicitlyAllowed(): void
    {
        $rule = $this->architecture()->layer('Missing', LayerSelector::all()->inPath('missing/**'))
            ->whereLayer('Missing')->mayNotDependOnLayers('API');
        $violations = $rule->check();
        self::assertCount(1, $violations);
        self::assertInstanceOf(EmptyLayerViolation::class, $violations[0]);
        self::assertSame('Missing', $violations[0]->layer);
        self::assertStringContainsString('No subjects matched layer Missing.', ViolationFormatter::format($violations));
        self::assertSame([], $rule->check(new CheckOptions(allowEmptyTests: true)));
    }

    public function testOverlappingNamespaceAndFileLayersFailExplicitly(): void
    {
        $rule = $this->architecture()->layer('DuplicateAPI', LayerSelector::all()->inNamespace('FixtureLayers\\Api'))
            ->whereLayer('API')->mayOnlyDependOnLayers('Domain');
        $this->expectException(UserError::class);
        $this->expectExceptionMessage('Overlapping layers "API" and "DuplicateAPI"');
        $rule->check();
    }

    public function testTypeOverlapWithNamespaceLayerIsDetected(): void
    {
        $rule = $this->architecture()->layer(
            'AlsoRepository',
            LayerSelector::all()->inNamespace('FixtureLayers\\Infrastructure'),
        )
            ->whereLayer('Storage')->mayNotDependOnLayers('API');
        $this->expectException(UserError::class);
        $this->expectExceptionMessage('Overlapping layers "Storage" and "AlsoRepository"');
        $rule->check();
    }

    public function testUndefinedLayerNamesFailWithoutAnalyzingTheProject(): void
    {
        $this->expectException(UserError::class);
        $this->expectExceptionMessage('Undefined layer "Missing"');
        ArchUnit::layers('does-not-exist')->layer('A', LayerSelector::all())
            ->whereLayer('A')->mayOnlyDependOnLayers('Missing');
    }

    public function testDuplicateLayerNamesAreRejected(): void
    {
        $this->expectException(UserError::class);
        $this->expectExceptionMessage('Duplicate layer "A"');
        ArchUnit::layers()->layer('A', LayerSelector::all())->layer('A', LayerSelector::all());
    }
}
