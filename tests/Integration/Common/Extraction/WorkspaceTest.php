<?php

declare(strict_types=1);

namespace ArchUnitPHP\Tests\Integration\Common\Extraction;

use ArchUnitPHP\ArchUnit;
use ArchUnitPHP\Common\Assertion\ProjectedDependencyViolation;
use ArchUnitPHP\Common\Error\DiagnosticCode;
use ArchUnitPHP\Common\Error\UserError;
use ArchUnitPHP\Common\Extraction\AnalysisOptions;
use ArchUnitPHP\Common\Extraction\ProjectAnalysis;
use ArchUnitPHP\Common\Extraction\ProjectAnalyzer;
use ArchUnitPHP\Common\FluentApi\CheckOptions;
use ArchUnitPHP\Common\FluentApi\ExtractionStrictness;
use ArchUnitPHP\Common\Projection\Edge;
use ArchUnitPHP\Common\Projection\TargetKind;
use ArchUnitPHP\Common\Source\ProjectLocator;
use ArchUnitPHP\Common\Source\SourcePackage;
use ArchUnitPHP\Graph\SnapshotProjection;
use ArchUnitPHP\Metrics\CouplingMetric;
use ArchUnitPHP\Metrics\StructuralMetric;
use PHPUnit\Framework\TestCase;

final class WorkspaceTest extends TestCase
{
    public function testPathRepositoriesAndExplicitRootsPreserveNestedPackageOwnership(): void
    {
        $locator = new ProjectLocator();
        $project = $locator->locate($this->fixture(), workspaceRoots: []);
        self::assertSame([
            'workspace/root', 'workspace/alpha', 'workspace/nested', 'workspace/beta', 'workspace/both',
            'workspace/common', 'workspace/devtools',
        ], array_map(static fn (SourcePackage $package): string => $package->name, $project->packages));
        self::assertSame('workspace/root', $project->packageForFile('src/RootService.php')?->name);
        self::assertSame('workspace/alpha', $project->packageForFile('packages/alpha/src/Consumer.php')?->name);
        self::assertSame(
            'workspace/nested',
            $project->packageForFile('packages/alpha/nested/plugin/src/Plugin.php')?->name,
        );
        self::assertContains('packages/alpha/tests/Check.php', $project->paths());
        self::assertNotContains('hidden/module/src/Hidden.php', $project->paths());
        self::assertNotContains('packages/alpha/vendor/vendor/toolkit/src/Client.php', $project->paths());

        $production = $locator->locate($this->fixture(), includeDev: false, workspaceRoots: []);
        self::assertNotContains('packages/alpha/tests/Check.php', $production->paths());
        $explicit = $locator->locate(
            $this->fixture(),
            ['.'],
            workspaceRoots: ['packages/alpha', 'packages/common'],
        );
        self::assertNotContains('packages/beta/src/Consumer.php', $explicit->paths());
        self::assertNotContains('packages/alpha/nested/plugin/src/Plugin.php', $explicit->paths());
        self::assertNotContains('hidden/module/src/Hidden.php', $explicit->paths());
        $scoped = $locator->locate(
            $this->fixture(),
            ['packages/common/src', 'packages/alpha/special'],
            workspaceRoots: [],
        );
        self::assertSame(['packages/alpha/special/Item.php', 'packages/common/src/Port.php'], $scoped->paths());
    }

    public function testSymbolResolutionRespectsLocalAndDeclaredDependencyScopes(): void
    {
        $analysis = (new ProjectAnalyzer())->analyze($this->fixture(), new AnalysisOptions(workspaceRoots: []));
        $root = 'src/RootService.php';
        self::assertSame([
            'packages/alpha/src/shared/Thing.php', 'packages/common/src/Port.php',
        ], $this->targets($analysis, $root));
        $relationship = $this->edge($analysis, $root, 'packages/alpha/src/shared/Thing.php');
        self::assertSame('workspace/root', $relationship->evidence[0]->sourcePackage);
        self::assertSame('workspace/alpha', $relationship->evidence[0]->targetPackage);

        self::assertSame([
            'packages/alpha/special/Item.php', 'packages/alpha/src/shared/Thing.php', 'packages/common/src/Port.php',
        ], $this->targets($analysis, 'packages/alpha/src/Consumer.php'));
        $vendor = $this->edge($analysis, 'packages/alpha/src/Consumer.php', 'vendor/toolkit');
        self::assertSame(TargetKind::ComposerPackage, $vendor->targetKind);
        self::assertNull($vendor->evidence[0]->targetPackage);
        self::assertSame(
            ['packages/beta/src/shared/Thing.php'],
            $this->targets($analysis, 'packages/beta/src/Consumer.php'),
        );
        self::assertSame(
            TargetKind::Unresolved,
            $this->edge($analysis, 'packages/beta/src/Consumer.php', 'Toolkit\\Client')->targetKind,
        );
        self::assertSame(
            TargetKind::Unresolved,
            $this->edge($analysis, 'packages/beta/src/Consumer.php', 'WorkspaceCommon\\Port')->targetKind,
        );
        self::assertSame(
            ['packages/devtools/src/Tool.php'],
            $this->targets($analysis, 'packages/alpha/tests/Check.php'),
        );
        self::assertSame(
            TargetKind::Unresolved,
            $this->edge($analysis, 'src/DevLeak.php', 'AlphaDev\\Check')->targetKind,
        );

        $ambiguous = array_filter($analysis->diagnostics, static fn ($diagnostic): bool =>
            $diagnostic->code === DiagnosticCode::AmbiguousSymbol);
        self::assertNotEmpty($ambiguous);
        foreach ($ambiguous as $diagnostic) {
            self::assertSame('packages/both/src/Ambiguous.php', $diagnostic->location->path);
            self::assertSame('Shared\\Thing', $diagnostic->detail);
        }
        self::assertSame([], array_filter($analysis->diagnostics, static fn ($diagnostic): bool =>
            $diagnostic->code === DiagnosticCode::DuplicateDeclaration));
    }

    public function testPackageGraphAndNamedTypeRulesKeepDuplicateNamesSeparate(): void
    {
        $workspace = new AnalysisOptions(workspaceRoots: []);
        $permissive = new CheckOptions(strictness: ExtractionStrictness::Permissive);
        $snapshot = ArchUnit::graph($this->fixture(), $workspace)->collapseToPackages()->snapshot();
        self::assertSame(SnapshotProjection::Packages, $snapshot->metadata->projection);
        $rootTargets = [];
        foreach ($snapshot->edges as $edge) {
            if (
                $edge->source === 'internal-package:workspace/root'
                && str_starts_with($edge->target, 'internal-package:')
            ) {
                $rootTargets[] = $edge->target;
            }
        }
        self::assertSame(['internal-package:workspace/alpha', 'internal-package:workspace/common'], $rootTargets);
        $types = ArchUnit::types($this->fixture(), $workspace)->withName('Beta\\Consumer');
        $targets = $types->shouldNot()->dependOnTypes()->withName('Shared\\Thing');
        self::assertSame([], $targets->inFile('packages/alpha/src/shared/Thing.php')->check($permissive));
        $violations = $targets->inFile('packages/beta/src/shared/Thing.php')->check($permissive);
        self::assertCount(1, $violations);
        self::assertInstanceOf(ProjectedDependencyViolation::class, $violations[0]);
        self::assertSame('workspace/beta::Beta\\Consumer', $violations[0]->dependency->sourceLabel);
        self::assertSame('workspace/beta::Shared\\Thing', $violations[0]->dependency->targetLabel);

        $metrics = ArchUnit::metrics($this->fixture(), $workspace);
        $same = $metrics->forTypes()->withName('Shared\\Thing')->metric(StructuralMetric::MethodCount)->results();
        self::assertCount(2, $same);
        self::assertSame([0, 1], [$same[0]->measurement->value, $same[1]->measurement->value]);
        self::assertSame(['workspace/alpha'], $same[0]->subject->packages);
        self::assertSame(['workspace/beta'], $same[1]->subject->packages);
        $coupling = $metrics->forPackages()->withName('workspace/root')->metric(CouplingMetric::EfferentCoupling);
        self::assertSame(2, $coupling->results($permissive)[0]->measurement->value);
    }

    public function testEditingNestedManifestInvalidatesTheWorkspaceGraphCache(): void
    {
        $temporary = tempnam(sys_get_temp_dir(), 'archunitphp');
        self::assertIsString($temporary);
        unlink($temporary);
        mkdir($temporary);
        mkdir($temporary . '/src');
        mkdir($temporary . '/packages/a/src', recursive: true);
        mkdir($temporary . '/packages/b/src', recursive: true);
        $paths = [
            'src/Consumer.php' => '<?php namespace Root; class Consumer { function get(): \\Shared\\Thing {} }',
            'packages/a/src/Thing.php' => '<?php namespace Shared; class Thing {}',
            'packages/b/src/Thing.php' => '<?php namespace Shared; class Thing {}',
            'packages/a/composer.json' => '{"name":"workspace/a","autoload":{"psr-4":{"Shared\\\\":"src"}}}',
            'packages/b/composer.json' => '{"name":"workspace/b","autoload":{"psr-4":{"Shared\\\\":"src"}}}',
            'composer.json' => '{"name":"workspace/root","autoload":{"psr-4":{"Root\\\\":"src"}},'
                . '"require":{"workspace/a":"*"}}',
        ];
        foreach ($paths as $path => $content) {
            file_put_contents($temporary . '/' . $path, $content);
        }
        try {
            $query = ArchUnit::graph($temporary, new AnalysisOptions(workspaceRoots: ['packages/*']))
                ->focus('src/Consumer.php');
            self::assertSame('internal-file:packages/a/src/Thing.php', $query->snapshot()->edges[0]->target);
            file_put_contents(
                $temporary . '/composer.json',
                str_replace('workspace/a', 'workspace/b', $paths['composer.json']),
            );
            self::assertSame('internal-file:packages/b/src/Thing.php', $query->snapshot()->edges[0]->target);
            file_put_contents(
                $temporary . '/packages/b/composer.json',
                str_replace('Shared', 'Other', $paths['packages/b/composer.json']),
            );
            self::assertSame('unresolved:Shared\\Thing', $query->snapshot()->edges[0]->target);
        } finally {
            foreach (array_keys($paths) as $path) {
                unlink($temporary . '/' . $path);
            }
            $directories = ['packages/a/src', 'packages/b/src', 'packages/a', 'packages/b', 'packages', 'src'];
            foreach ($directories as $directory) {
                rmdir($temporary . '/' . $directory);
            }
            rmdir($temporary);
        }
    }

    public function testWorkspaceRootsCannotEscapeTheProject(): void
    {
        $this->expectException(UserError::class);
        (new ProjectLocator())->locate($this->fixture(), workspaceRoots: ['../outside']);
    }

    /** @return list<string> */
    private function targets(ProjectAnalysis $analysis, string $source): array
    {
        $targets = [];
        foreach ($analysis->graph as $edge) {
            if ($edge->source === $source && $edge->targetKind === TargetKind::InternalFile && !$edge->isSelfEdge()) {
                $targets[] = $edge->target;
            }
        }

        return $targets;
    }

    private function edge(ProjectAnalysis $analysis, string $source, string $target): Edge
    {
        foreach ($analysis->graph as $edge) {
            if ($edge->source === $source && $edge->target === $target) {
                return $edge;
            }
        }

        throw new \LogicException('Expected dependency ' . $source . ' -> ' . $target);
    }

    private function fixture(): string
    {
        return dirname(__DIR__, 3) . '/Fixtures/Workspace';
    }
}
