<?php

declare(strict_types=1);

namespace ArchUnitPHP\Tests\Integration\Graph;

use ArchUnitPHP\ArchUnit;
use ArchUnitPHP\Common\Error\SourceError;
use ArchUnitPHP\Graph\GraphSnapshot;
use ArchUnitPHP\Graph\SnapshotNode;
use ArchUnitPHP\Graph\SnapshotProjection;
use PHPUnit\Framework\TestCase;

final class GraphQueryTest extends TestCase
{
    public function testFileAndFolderProjectionsRetainRawEvidenceAndIsolatedNodes(): void
    {
        $query = ArchUnit::graph(dirname(__DIR__, 2) . '/Fixtures/Layers');
        $files = $query->snapshot();
        self::assertCount(4, $files->nodes);
        self::assertCount(3, $files->edges);
        self::assertSame(SnapshotProjection::Files, $files->metadata->projection);
        self::assertSame(
            ['src/Api/Endpoint.php', 'src/Domain/Service.php', 'src/Infrastructure/Repository.php'],
            self::labels($query->reachableFrom('src/Api/**')->snapshot()),
        );
        self::assertSame(
            ['src/Api/Endpoint.php', 'src/Domain/Service.php', 'src/Infrastructure/Repository.php'],
            self::labels($query->dependentsOf('src/Domain/**')->snapshot()),
        );

        $folders = $query->collapseToFolders()->snapshot();
        self::assertSame(SnapshotProjection::Folders, $folders->metadata->projection);
        self::assertSame(['src/Api', 'src/Domain', 'src/Infrastructure', 'src/Support'], self::labels($folders));
        self::assertSame('src/Api/Endpoint.php', $folders->edges[0]->evidence[0]->source);
        self::assertSame('src/Domain/Service.php', $folders->edges[0]->evidence[0]->target);

        $topLevel = $query->collapseToFolders(1)->snapshot();
        self::assertSame(['src'], self::labels($topLevel));
        self::assertCount(4, $topLevel->nodes[0]->files);
        self::assertSame([], $topLevel->edges);
        self::assertCount(4, $query->snapshot()->nodes);
    }

    public function testNamespaceProjectionPreservesSameFileReferencesAndCanBeQueried(): void
    {
        $query = ArchUnit::graph(dirname(__DIR__, 2) . '/Fixtures/Namespaces')->collapseToNamespaces();
        $graph = $query->snapshot();
        self::assertSame(SnapshotProjection::Namespaces, $graph->metadata->projection);
        self::assertSame([
            '<global>', 'FixtureNS\\Api\\Nested', 'FixtureNS\\Domain', 'FixtureNS\\Utility',
            'FixtureNS\\Utility\\Nested',
        ], self::labels($graph));
        $focused = $query->excluding('<global>')->focus('FixtureNS/Domain')->snapshot();
        self::assertSame(['FixtureNS\\Api\\Nested', 'FixtureNS\\Domain'], self::labels($focused));
        self::assertCount(2, $focused->edges);
        foreach ($focused->edges as $edge) {
            self::assertSame('Multiple.php', $edge->evidence[0]->source);
            self::assertSame('Multiple.php', $edge->evidence[0]->target);
        }
    }

    public function testSnapshotRetainsDiagnosticsForInspection(): void
    {
        $query = ArchUnit::graph(dirname(__DIR__, 2) . '/Fixtures/Targets');
        $snapshot = $query->snapshot();
        self::assertNotEmpty($snapshot->metadata->diagnostics);
        self::assertNotEmpty(array_filter(
            $snapshot->nodes,
            static fn (SnapshotNode $node): bool => str_starts_with($node->id, 'unresolved:'),
        ));
        self::assertNotEmpty(array_filter(
            $snapshot->nodes,
            static fn (SnapshotNode $node): bool => str_starts_with($node->id, 'composer-package:'),
        ));
        self::assertSame(
            json_encode($snapshot, JSON_THROW_ON_ERROR),
            json_encode($query->snapshot(), JSON_THROW_ON_ERROR),
        );
    }

    public function testQueryIsLazyAndItsCacheInvalidatesChangedFiles(): void
    {
        $temporary = tempnam(sys_get_temp_dir(), 'archunitphp');
        self::assertIsString($temporary);
        unlink($temporary);
        $query = ArchUnit::graph($temporary)->reachableFrom('One.php');
        mkdir($temporary);
        file_put_contents($temporary . '/composer.json', '{}');
        file_put_contents($temporary . '/One.php', '<?php function start(): void {}');
        file_put_contents($temporary . '/Two.php', '<?php function finish(): void {}');
        try {
            self::assertSame(['One.php'], self::labels($query->snapshot()));
            file_put_contents($temporary . '/One.php', '<?php function start(): void { finish(); }');
            self::assertSame(['One.php', 'Two.php'], self::labels($query->snapshot()));
        } finally {
            unlink($temporary . '/One.php');
            unlink($temporary . '/Two.php');
            unlink($temporary . '/composer.json');
            rmdir($temporary);
        }
        $this->expectException(SourceError::class);
        $query->snapshot();
    }

    /** @return list<string> */
    private static function labels(GraphSnapshot $graph): array
    {
        return array_map(static fn (SnapshotNode $node): string => $node->label, $graph->nodes);
    }
}
