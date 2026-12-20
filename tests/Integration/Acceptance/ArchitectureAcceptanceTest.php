<?php

declare(strict_types=1);

namespace ArchUnitPHP\Tests\Integration\Acceptance;

use ArchUnitPHP\ArchUnit;
use ArchUnitPHP\Common\Error\IncompleteAnalysis;
use ArchUnitPHP\Common\Error\TechnicalError;
use ArchUnitPHP\Common\FluentApi\Checkable;
use ArchUnitPHP\Common\FluentApi\CheckOptions;
use ArchUnitPHP\Common\FluentApi\ExtractionStrictness;
use ArchUnitPHP\Common\Logging\LogEvent;
use ArchUnitPHP\Common\Projection\ImportKind;
use ArchUnitPHP\Common\Projection\TargetKind;
use ArchUnitPHP\Files\FileInfo;
use ArchUnitPHP\Graph\GraphFormat;
use ArchUnitPHP\Graph\SnapshotNode;
use ArchUnitPHP\Layers\LayerSelector;
use ArchUnitPHP\Metrics\MetricReport;
use ArchUnitPHP\Metrics\StructuralMetric;
use ArchUnitPHP\Slices\PlantUmlDiagram;
use ArchUnitPHP\Testing\ArchAssert;
use ArchUnitPHP\Testing\PHPUnit\ArchitectureConstraint;
use ArchUnitPHP\Tests\Integration\Common\Logging\RecordingLogger;
use PHPUnit\Framework\TestCase;

final class ArchitectureAcceptanceTest extends TestCase
{
    public function testRationaleBranchesKeepOneExtractionAndOriginalViolationFacts(): void
    {
        $root = $this->project('violating');
        $plain = ArchUnit::files($root)->inFolder('src/Api')->shouldNot()->dependOnFiles()
            ->inFolder('src/Infrastructure');
        $first = $plain->because('The API depends on stable contracts.');
        $second = $first->because('Infrastructure must be replaceable.')->except('unused.php');
        $logger = new RecordingLogger();
        $options = new CheckOptions(logger: $logger, strictness: ExtractionStrictness::Diagnostic);
        $violations = $first->check($options);
        self::assertNotEmpty($violations);
        self::assertSame(1, count(array_keys($logger->names(), LogEvent::CheckStarted->value, true)));
        self::assertSame(1, count(array_keys($logger->names(), LogEvent::ParseStarted->value, true)));
        $logger->events = [];
        $bare = $plain->check($options);
        self::assertSame(1, count(array_keys($logger->names(), LogEvent::CacheHit->value, true)));
        self::assertNotContains(LogEvent::ParseStarted->value, $logger->names());
        $other = $second->check($options);
        foreach ($bare as $index => $violation) {
            self::assertNull($violation->rule->rationale);
            self::assertSame($violation->jsonSerialize()['facts'], $violations[$index]->jsonSerialize()['facts']);
            self::assertSame('The API depends on stable contracts.', $violations[$index]->rule->rationale);
            self::assertSame('Infrastructure must be replaceable.', $other[$index]->rule->rationale);
        }
    }

    public function testEveryRuleFamilyCarriesRationaleToRealProjectViolations(): void
    {
        $root = $this->project('violating');
        $reason = 'Keep the architectural boundary explicit.';
        $files = ArchUnit::files($root)->inFolder('src/**');
        $types = ArchUnit::types($root)->inNamespace('Acceptance\\**');
        $namespaces = ArchUnit::namespaces($root)->withName('Acceptance\\**');
        $slices = ArchUnit::slices($root)->byNamespace('Acceptance');
        $diagram = PlantUmlDiagram::parse(ArchUnit::slices($this->project('clean'))
            ->byNamespace('Acceptance')->renderPlantUml());
        $rules = [
            $files->should()->haveName('Expected.php')->because($reason),
            $files->should()->haveNoCycles()->because($reason),
            $files->should()->adhereTo(static fn (): bool => false, 'Forbidden')->because($reason),
            $files->inFolder('missing')->should()->haveName('Expected.php')->because($reason),
            ArchUnit::files($this->project('clean'))->inFolder('src/Infrastructure')
                ->shouldNot()->dependOnExternalModules()->because($reason)->matching('acme/toolkit'),
            $types->inNamespace('Acceptance\\Api')->shouldNot()->dependOnTypes()
                ->because($reason)->inNamespace('Acceptance\\Infrastructure'),
            $types->should()->haveNoCycles()->because($reason),
            $namespaces->withName('Acceptance\\Api')->shouldNot()->dependOnNamespaces()
                ->because($reason)->withName('Acceptance\\Infrastructure'),
            $namespaces->should()->haveNoCycles()->because($reason),
            ArchUnit::layers($root)->layer('API', LayerSelector::all()->inFolder('src/Api'))
                ->layer('Infrastructure', LayerSelector::all()->inFolder('src/Infrastructure'))
                ->because($reason)->layer('Missing', LayerSelector::all()->inFolder('missing'))
                ->whereLayer('API')->mayNotDependOnLayers('Infrastructure'),
            $slices->withName('Api', 'Infrastructure')->shouldNot()->dependOnEachOther()->because($reason),
            $slices->withName('Api')->shouldNot()->dependOnSlices()->because($reason)->withName('Infrastructure'),
            $slices->should()->adhereToPlantUml($diagram)->because($reason),
            ArchUnit::metrics($root)->forTypes()->withName('Acceptance\\Api\\Service')
                ->metric(StructuralMetric::MethodCount)->should()->beBelowOrEqual(2)->because($reason),
        ];
        $options = new CheckOptions(strictness: ExtractionStrictness::Permissive);
        foreach ($rules as $rule) {
            $violations = $rule->check($options);
            self::assertNotEmpty($violations);
            foreach ($violations as $violation) {
                self::assertSame($reason, $violation->rule->rationale);
            }
        }
    }

    public function testTheSamePublicRulesPassTheCleanProjectAndFailTheViolatingProject(): void
    {
        $clean = $this->rules($this->project('clean'));
        $violating = $this->rules($this->project('violating'));
        $diagnostic = new CheckOptions(strictness: ExtractionStrictness::Diagnostic);
        self::assertSame(array_keys($clean), array_keys($violating));
        foreach ($clean as $name => $rule) {
            self::assertThat($rule, new ArchitectureConstraint(), $name);
            ArchAssert::passes($rule);
            $bad = $violating[$name];
            self::assertThat($bad, new ArchitectureConstraint(expectPassing: false, options: $diagnostic), $name);
            ArchAssert::fails($bad, $diagnostic);
        }
    }

    public function testComposerClassmapFilesAutoloadIncludesAndPinnedVendorDependenciesResolveWithoutExecution(): void
    {
        $snapshot = ArchUnit::graph($this->project('clean'))->snapshot();
        self::assertSame([], $snapshot->metadata->diagnostics);
        $apiTargets = [];
        $vendor = [];
        foreach ($snapshot->edges as $edge) {
            if ($edge->source === 'internal-file:src/Api/Service.php') {
                $apiTargets[] = $edge->evidence[0]->target;
            }
            if ($edge->target === 'composer-package:acme/toolkit') {
                $vendor[] = $edge;
            }
        }
        self::assertSame([
            'bootstrap/helpers.php', 'bootstrap/settings.php', 'legacy/Clock.php', 'src/Domain/Port.php',
        ], $apiTargets);
        self::assertCount(1, $vendor);
        self::assertSame(TargetKind::ComposerPackage, $vendor[0]->evidence[0]->targetKind);
        self::assertContains(ImportKind::Instantiation, $vendor[0]->evidence[0]->importKinds);

        $external = ArchUnit::files($this->project('clean'))->inFolder('src/Infrastructure');
        self::assertSame([], $external->should()->dependOnExternalModules()->matching('acme/toolkit')->check());
        self::assertCount(1, $external->shouldNot()->dependOnExternalModules()->matching('acme/toolkit')->check());

        $unresolved = ArchUnit::graph($this->project('violating'))->snapshot();
        self::assertNotEmpty($unresolved->metadata->diagnostics);
        self::assertNotEmpty(array_filter(
            $unresolved->nodes,
            static fn (SnapshotNode $node): bool => $node->kind->value === 'unresolved',
        ));
        $this->expectException(IncompleteAnalysis::class);
        $this->rules($this->project('violating'))['files']->check();
    }

    public function testDiagramAndReportTerminalsUseTheRealFixtureSnapshots(): void
    {
        $clean = ArchUnit::slices($this->project('clean'))->byNamespace('Acceptance');
        $bad = ArchUnit::slices($this->project('violating'))->byNamespace('Acceptance');
        $diagram = PlantUmlDiagram::parse($clean->renderPlantUml());
        self::assertSame([], $clean->should()->adhereToPlantUml($diagram)->check());
        $permissive = new CheckOptions(strictness: ExtractionStrictness::Permissive);
        self::assertNotEmpty($bad->should()->adhereToPlantUml($diagram)->check($permissive));
        $graph = ArchUnit::graph($this->project('clean'))->collapseToNamespaces();
        foreach (GraphFormat::cases() as $format) {
            self::assertNotEmpty($graph->render($format));
        }
        $metric = ArchUnit::metrics($this->project('violating'))->forTypes()->withName('Acceptance\\Api\\Service')
            ->metric(StructuralMetric::MethodCount);
        $report = MetricReport::create()->withMetrics($metric)->withChecks($metric->should()->beBelowOrEqual(2))
            ->withGraph(ArchUnit::graph($this->project('violating'))->collapseToNamespaces());
        $html = $report->render();
        self::assertStringContainsString('metric-threshold', $html);
        self::assertStringContainsString('dynamic-class', $html);
    }

    public function testExportTerminalsReportWriteFailures(): void
    {
        $root = $this->project('clean');
        $graph = ArchUnit::graph($root);
        $slices = ArchUnit::slices($root)->byNamespace('Acceptance');
        $report = MetricReport::create()->withGraph($graph);
        $directory = tempnam(sys_get_temp_dir(), 'archunitphp');
        self::assertIsString($directory);
        unlink($directory);
        mkdir($directory);
        try {
            $exports = [
                fn () => $graph->export(GraphFormat::Json, $directory),
                fn () => $slices->exportPlantUml($directory),
                fn () => $report->export($directory),
            ];
            foreach ($exports as $export) {
                try {
                    $export();
                    self::fail('An export to a directory must fail.');
                } catch (TechnicalError $error) {
                    self::assertStringContainsString('Cannot write', $error->getMessage());
                }
            }
        } finally {
            rmdir($directory);
        }
    }

    /** @return array<string, Checkable> */
    private function rules(string $root): array
    {
        $files = ArchUnit::files($root)->inFolder('src/**');
        $types = ArchUnit::types($root)->inNamespace('Acceptance\\**');
        $namespaces = ArchUnit::namespaces($root)->withName('Acceptance\\**');
        $slices = ArchUnit::slices($root)->byNamespace('Acceptance');

        return [
            'files' => $files->inFolder('src/Api')->shouldNot()->dependOnFiles()->inFolder('src/Infrastructure'),
            'file cycles' => $files->should()->haveNoCycles(),
            'types' => $types->inNamespace('Acceptance\\Api')->shouldNot()->dependOnTypes()
                ->inNamespace('Acceptance\\Infrastructure'),
            'type cycles' => $types->should()->haveNoCycles(),
            'namespaces' => $namespaces->withName('Acceptance\\Api')->shouldNot()->dependOnNamespaces()
                ->withName('Acceptance\\Infrastructure'),
            'namespace cycles' => $namespaces->should()->haveNoCycles(),
            'layers' => ArchUnit::layers($root)
                ->layer('API', LayerSelector::all()->inFolder('src/Api'))
                ->layer('Infrastructure', LayerSelector::all()->inFolder('src/Infrastructure'))
                ->whereLayer('API')->mayNotDependOnLayers('Infrastructure'),
            'slices' => $slices->withName('Api', 'Infrastructure')->shouldNot()->dependOnEachOther(),
            'slice targets' => $slices->withName('Api')->shouldNot()->dependOnSlices()->withName('Infrastructure'),
            'metrics' => ArchUnit::metrics($root)->forTypes()->withName('Acceptance\\Api\\Service')
                ->metric(StructuralMetric::MethodCount)->should()->beBelowOrEqual(2),
            'custom file' => $files->inFolder('src/Api')->should()->adhereTo(
                static fn (FileInfo $file): bool => !str_contains($file->content, 'Infrastructure\\Repository'),
                'API avoids repository implementation',
            ),
        ];
    }

    private function project(string $variant): string
    {
        return dirname(__DIR__, 2) . '/Fixtures/Acceptance/' . $variant;
    }
}
