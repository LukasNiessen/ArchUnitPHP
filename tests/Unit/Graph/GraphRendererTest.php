<?php

declare(strict_types=1);

namespace ArchUnitPHP\Tests\Unit\Graph;

use ArchUnitPHP\Common\Projection\DependencyEvidence;
use ArchUnitPHP\Common\Projection\Edge;
use ArchUnitPHP\Common\Projection\ImportKind;
use ArchUnitPHP\Common\Projection\TargetKind;
use ArchUnitPHP\Graph\GraphFormat;
use ArchUnitPHP\Graph\GraphSnapshot;
use ArchUnitPHP\Graph\SnapshotEdge;
use ArchUnitPHP\Graph\SnapshotNode;
use ArchUnitPHP\Graph\SnapshotNodeKind;
use DOMDocument;
use DOMXPath;
use PHPUnit\Framework\TestCase;

final class GraphRendererTest extends TestCase
{
    public function testAllFormatsMatchTheirGoldenFiles(): void
    {
        $graph = self::fixture();
        foreach (GraphFormat::cases() as $format) {
            $expected = dirname(__DIR__, 2) . '/Fixtures/GraphExports/graph.' . $format->value;
            self::assertStringEqualsFile($expected, $graph->render($format), $format->value);
            self::assertSame($graph->render($format), $graph->render($format));
        }
    }

    public function testHostileLabelsAndEvidenceAreEscapedOrRoundTripSafely(): void
    {
        $label = "=1+1\"\\N\n<script>alert(1)</script>#`";
        $source = new SnapshotNode(SnapshotNodeKind::File, 'A.php', ['A.php']);
        $target = new SnapshotNode(SnapshotNodeKind::Unresolved, $label);
        $edge = new Edge('A.php', $label, TargetKind::Unresolved, [
            new DependencyEvidence(ImportKind::FunctionCall, 7, $label),
        ]);
        $graph = new GraphSnapshot([$source, $target], [new SnapshotEdge($source->id, $target->id, [$edge])]);

        $dot = $graph->render(GraphFormat::Dot);
        self::assertStringContainsString('n1 [label="=1+1\\"', $dot);
        self::assertStringNotContainsString("\n<script>", $dot);
        $d2 = $graph->render(GraphFormat::D2);
        self::assertStringContainsString('n1: "=1+1\\"', $d2);
        $mermaid = $graph->render(GraphFormat::Mermaid);
        self::assertStringContainsString('#34;', $mermaid);
        self::assertStringContainsString('#60;script#62;', $mermaid);
        self::assertStringContainsString('#35;#96;', $mermaid);
        self::assertStringNotContainsString('<script>', $mermaid);

        $json = json_decode($graph->render(GraphFormat::Json), true, flags: JSON_THROW_ON_ERROR);
        self::assertSame(
            json_decode(json_encode($graph, JSON_THROW_ON_ERROR), true, flags: JSON_THROW_ON_ERROR),
            $json,
        );
        $rows = array_map(
            static fn (string $row): array => str_getcsv($row, escape: ''),
            explode("\r\n", rtrim($graph->render(GraphFormat::Csv), "\r\n")),
        );
        self::assertCount(5, $rows);
        self::assertIsString($rows[3][2]);
        self::assertStringStartsWith("'=1+1", $rows[3][2]);
        self::assertIsString($rows[4][6]);
        $expected = json_encode($graph->edges[0]->jsonSerialize()['evidence'], JSON_THROW_ON_ERROR);
        self::assertSame(
            json_decode($expected, true, flags: JSON_THROW_ON_ERROR),
            json_decode($rows[4][6], true, flags: JSON_THROW_ON_ERROR),
        );

        $html = $graph->render(GraphFormat::Html);
        self::assertStringNotContainsString('<script>', $html);
        self::assertStringContainsString('&lt;script&gt;', $html);
        $document = new DOMDocument();
        self::assertTrue($document->loadHTML($html, LIBXML_NONET));
        $xpath = new DOMXPath($document);
        self::assertSame(0.0, $xpath->evaluate('count(//script)'));
        self::assertSame(1.0, $xpath->evaluate('count(//a[@href="#n1"])'));
        self::assertSame(1.0, $xpath->evaluate('count(//meta[@http-equiv="Content-Security-Policy"])'));
    }

    public static function fixture(): GraphSnapshot
    {
        $a = new SnapshotNode(SnapshotNodeKind::File, 'A.php', ['A.php']);
        $b = new SnapshotNode(SnapshotNodeKind::File, 'B.php', ['B.php']);
        $isolated = new SnapshotNode(SnapshotNodeKind::File, 'Isolated.php', ['Isolated.php']);
        $edge = new Edge('A.php', 'B.php', TargetKind::InternalFile, [
            new DependencyEvidence(ImportKind::ClassImport, 3, 'Example\\B'),
        ]);

        return new GraphSnapshot([$isolated, $b, $a], [new SnapshotEdge($a->id, $b->id, [$edge])]);
    }
}
