<?php

declare(strict_types=1);

namespace ArchUnitPHP\Tests\Integration\Slices;

use ArchUnitPHP\ArchUnit;
use ArchUnitPHP\Slices\DiagramDifference;
use ArchUnitPHP\Slices\DiagramViolation;
use ArchUnitPHP\Slices\PlantUmlDiagram;
use ArchUnitPHP\Testing\ViolationFormatter;
use PHPUnit\Framework\TestCase;

final class PlantUmlRulesTest extends TestCase
{
    public function testExportedComponentDiagramsAreValidArchitectureRules(): void
    {
        $fixture = dirname(__DIR__, 2) . '/Fixtures/Slices';
        $slices = ArchUnit::slices($fixture)->byFolder('src/Modules');
        self::assertStringEqualsFile($fixture . '/architecture.puml', $slices->renderPlantUml());
        $diagram = PlantUmlDiagram::parse($slices->renderPlantUml());
        self::assertSame([], $slices->should()->adhereToPlantUml($diagram)->check());
        self::assertSame([], $slices->should()->adhereToPlantUml($fixture . '/architecture.puml')->check());

        $inverse = $slices->shouldNot()->adhereToPlantUml($diagram)->check();
        self::assertCount(1, $inverse);
        self::assertInstanceOf(DiagramViolation::class, $inverse[0]);
        self::assertSame(DiagramDifference::UnexpectedAdherence, $inverse[0]->difference);

        $path = tempnam(sys_get_temp_dir(), 'archunitphp');
        self::assertIsString($path);
        try {
            $slices->exportPlantUml($path);
            self::assertStringEqualsFile($path, $diagram->render());
            self::assertSame([], $slices->should()->adhereToPlantUml($path)->check());
        } finally {
            unlink($path);
        }
    }

    public function testAllThreeDependencyDifferencesRetainTheirEvidence(): void
    {
        $fixture = dirname(__DIR__, 2) . '/Fixtures/Namespaces';
        $slices = ArchUnit::slices($fixture)->byNamespace('FixtureNS');
        $violations = $slices->should()->adhereToPlantUml($fixture . '/inaccurate.puml')->check();
        self::assertCount(3, $violations);
        $byKind = [];
        foreach ($violations as $violation) {
            self::assertInstanceOf(DiagramViolation::class, $violation);
            $byKind[$violation->difference->value] = $violation;
        }
        $missing = $byKind['missing-dependency'] ?? throw new \LogicException('Expected a missing dependency.');
        $extra = $byKind['extra-dependency'] ?? throw new \LogicException('Expected an extra dependency.');
        $forbidden = $byKind['forbidden-dependency'] ?? throw new \LogicException('Expected a forbidden dependency.');
        self::assertSame('Api', $missing->source);
        self::assertSame('Domain', $missing->target);
        self::assertSame('Multiple.php', $missing->location?->path);
        self::assertSame('Domain', $extra->source);
        self::assertSame('Utility', $extra->target);
        self::assertNull($extra->dependency);
        self::assertSame('Api', $forbidden->source);
        self::assertSame('Utility', $forbidden->target);
        self::assertNotNull($forbidden->dependency);
        self::assertSame('OnlyNamespace.php', $forbidden->dependency->cumulatedEdges[0]->target);
        self::assertStringContainsString(
            'Diagram forbids dependency Api -> Utility.',
            ViolationFormatter::format($violations),
        );
        self::assertSame([], $slices->shouldNot()->adhereToPlantUml($fixture . '/inaccurate.puml')->check());
    }

    public function testIsolatedComponentsAreComparedEvenWithoutDependencies(): void
    {
        $slices = ArchUnit::slices(dirname(__DIR__, 2) . '/Fixtures/Slices')->byFolder('src/Modules')
            ->withName('Inventory');
        $violations = $slices->should()->adhereToPlantUml(new PlantUmlDiagram(['Missing']))->check();
        self::assertCount(2, $violations);
        $differences = [];
        foreach ($violations as $violation) {
            self::assertInstanceOf(DiagramViolation::class, $violation);
            $differences[] = $violation->difference;
        }
        self::assertContains(DiagramDifference::MissingComponent, $differences);
        self::assertContains(DiagramDifference::ExtraComponent, $differences);
    }
}
