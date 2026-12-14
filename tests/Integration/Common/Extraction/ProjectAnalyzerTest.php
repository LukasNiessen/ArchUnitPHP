<?php

declare(strict_types=1);

namespace ArchUnitPHP\Tests\Integration\Common\Extraction;

use ArchUnitPHP\Common\Extraction\AnalysisOptions;
use ArchUnitPHP\Common\Extraction\ProjectAnalyzer;
use ArchUnitPHP\Common\Projection\DependencyEvidence;
use ArchUnitPHP\Common\Projection\Edge;
use ArchUnitPHP\Common\Projection\ImportKind;
use ArchUnitPHP\Common\Projection\TargetKind;
use PHPUnit\Framework\TestCase;

final class ProjectAnalyzerTest extends TestCase
{
    public function testGraphContainsSelfEdgesAndCoalescedPhpAndComposerEvidence(): void
    {
        $root = dirname(__DIR__, 3) . '/Fixtures/Targets';
        $analysis = (new ProjectAnalyzer())->analyze($root);

        $self = [];
        $edges = [];
        foreach ($analysis->graph as $edge) {
            if ($edge->isSelfEdge()) {
                $self[] = $edge->source;
            } else {
                $edges[$edge->identity()] = $edge;
            }
        }

        self::assertSame(['src/Consumer.php', 'src/Island.php', 'src/Local.php'], $self);
        $composer = $edges["src/Consumer.php\0example/library\0composer-package"];
        self::assertSame(
            [ImportKind::ClassImport, ImportKind::FunctionCall, ImportKind::Include, ImportKind::Instantiation],
            $composer->importKinds,
        );
        self::assertSame(
            [7, 17, 18, 12],
            array_map(static fn (DependencyEvidence $item): ?int => $item->line, $composer->evidence),
        );
        self::assertSame('Vendor\\Library\\Client', $composer->evidence[0]->symbol);
        self::assertSame('vendor/example/library/bootstrap.php', $composer->evidence[2]->symbol);
        self::assertArrayHasKey("src/Consumer.php\0src/Local.php\0internal-file", $edges);
        self::assertArrayHasKey("src/Consumer.php\0Vendor\\Library\\Generated\0unresolved", $edges);
    }

    public function testDuplicateIncludesRetainDistinctOrderedEvidence(): void
    {
        $root = dirname(__DIR__, 3) . '/Fixtures/Includes';
        $analyzer = new ProjectAnalyzer();
        $analysis = $analyzer->analyze($root);
        $parallel = array_values(array_filter(
            $analysis->graph->edges,
            static fn (Edge $edge): bool => $edge->source === 'src/Caller.php' && $edge->target === 'src/Target.php'
                && $edge->targetKind === TargetKind::InternalFile,
        ));

        self::assertCount(1, $parallel);
        self::assertSame([ImportKind::Include, ImportKind::IncludeOnce], $parallel[0]->importKinds);
        self::assertSame(
            [5, 6],
            array_map(static fn (DependencyEvidence $item): ?int => $item->line, $parallel[0]->evidence),
        );
        self::assertFalse($analysis->graph->equals($analyzer->analyze($root, new AnalysisOptions(
            workingDirectory: '.',
            includePath: [],
        ))->graph));
    }
}
