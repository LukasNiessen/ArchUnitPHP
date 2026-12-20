<?php

declare(strict_types=1);

namespace ArchUnitPHP\Tests\Integration\Metrics;

use ArchUnitPHP\ArchUnit;
use ArchUnitPHP\Common\Error\AnalysisDiagnostic;
use ArchUnitPHP\Common\Error\DiagnosticCode;
use ArchUnitPHP\Common\Error\UserError;
use ArchUnitPHP\Common\Projection\DependencyEvidence;
use ArchUnitPHP\Common\Projection\Edge;
use ArchUnitPHP\Common\Projection\ImportKind;
use ArchUnitPHP\Common\Projection\TargetKind;
use ArchUnitPHP\Common\Source\SourceLocation;
use ArchUnitPHP\Graph\GraphSnapshot;
use ArchUnitPHP\Graph\SnapshotEdge;
use ArchUnitPHP\Graph\SnapshotMetadata;
use ArchUnitPHP\Graph\SnapshotNode;
use ArchUnitPHP\Graph\SnapshotNodeKind;
use ArchUnitPHP\Metrics\MetricDefinition;
use ArchUnitPHP\Metrics\MetricReport;
use ArchUnitPHP\Metrics\MetricValue;
use ArchUnitPHP\Metrics\StructuralMetric;
use DOMDocument;
use DOMElement;
use DOMXPath;
use PHPUnit\Framework\TestCase;

final class MetricReportTest extends TestCase
{
    public function testRealProjectReportMatchesGoldenAndCanBeExported(): void
    {
        $report = self::fixture();
        $html = $report->render();
        self::assertStringEqualsFile(dirname(__DIR__, 2) . '/Fixtures/Reports/metrics.html', $html);
        self::assertSame($html, $report->render());
        self::assertStringNotContainsString('final class Endpoint', $html);
        $path = tempnam(sys_get_temp_dir(), 'archunitphp');
        self::assertIsString($path);
        try {
            $report->export($path);
            self::assertStringEqualsFile($path, $html);
        } finally {
            unlink($path);
        }
        $document = self::html($html);
        $xpath = new DOMXPath($document);
        self::assertSame(1.0, $xpath->evaluate('count(//*[@id="metrics"]//tbody/tr)'));
        self::assertSame(3.0, $xpath->evaluate('count(//*[@data-graph-node])'));
        self::assertSame(3.0, $xpath->evaluate('count(//*[@data-graph-edge])'));
        self::assertSame(4.0, $xpath->evaluate('count(//*[@id="graph-focus"]/option)'));
        self::assertSame(1.0, $xpath->evaluate('count(//*[@id="checks"]/details)'));
    }

    public function testHostileDataIsEscapedInHtmlAndRetainedInTheJsonPayload(): void
    {
        $hostile = '</script><img src="https://example.invalid/x" onerror="alert(1)">';
        $source = new SnapshotNode(SnapshotNodeKind::File, 'A.php');
        $target = new SnapshotNode(SnapshotNodeKind::Unresolved, $hostile);
        $edge = new Edge('A.php', $hostile, TargetKind::Unresolved, [
            new DependencyEvidence(ImportKind::FunctionCall, 1, $hostile),
        ]);
        $metadata = new SnapshotMetadata(diagnostics: [new AnalysisDiagnostic(
            DiagnosticCode::UnresolvedSymbol,
            new SourceLocation('A.php', 1),
            ImportKind::FunctionCall,
            $hostile,
        )]);
        $graph = new GraphSnapshot(
            [$source, $target],
            [new SnapshotEdge($source->id, $target->id, [$edge])],
            $metadata,
        );
        $query = ArchUnit::metrics(dirname(__DIR__, 2) . '/Fixtures/Layers')->customMetric(
            new MetricDefinition('custom.hostile', $hostile, $hostile, $hostile),
            static fn (): MetricValue => MetricValue::unavailable($hostile),
        );
        $html = MetricReport::create()->withMetrics($query)->withGraph($graph)
            ->withChecks($query->should()->beBelow(1)->because($hostile))->render();
        self::assertStringNotContainsString($hostile, $html);
        self::assertStringContainsString('&lt;/script&gt;', $html);
        $document = self::html($html);
        $xpath = new DOMXPath($document);
        self::assertSame(0.0, $xpath->evaluate('count(//img)'));
        self::assertSame(2.0, $xpath->evaluate('count(//script)'));
        self::assertSame(0.0, $xpath->evaluate('count(//script[@src])'));
        self::assertSame(1.0, $xpath->evaluate('count(//*[@id="diagnostics"]//tbody/tr)'));

        $json = $document->getElementById('archunit-data');
        self::assertInstanceOf(DOMElement::class, $json);
        self::assertStringContainsString('\\u003C/script\\u003E', $json->textContent);
        $payload = json_decode($json->textContent, true, flags: JSON_THROW_ON_ERROR);
        self::assertIsArray($payload);
        self::assertIsArray($payload['definitions']);
        self::assertIsArray($payload['definitions'][0]);
        self::assertSame($hostile, $payload['definitions'][0]['label']);
        self::assertIsArray($payload['violations']);
        self::assertIsArray($payload['violations'][0]);
        self::assertIsArray($payload['violations'][0]['rule']);
        self::assertSame($hostile, $payload['violations'][0]['rule']['rationale']);
        self::assertSame('Because ' . $hostile, $xpath->evaluate('string(//*[@id="checks"]/details/p)'));

        $policies = $xpath->query('//meta[@http-equiv="Content-Security-Policy"]');
        self::assertNotFalse($policies);
        $csp = $policies->item(0);
        $style = $document->getElementsByTagName('style')->item(0);
        $script = $document->getElementsByTagName('script')->item(1);
        self::assertInstanceOf(DOMElement::class, $csp);
        self::assertInstanceOf(DOMElement::class, $style);
        self::assertInstanceOf(DOMElement::class, $script);
        $policy = $csp->getAttribute('content');
        self::assertStringContainsString("default-src 'none'", $policy);
        $styleHash = 'sha256-' . base64_encode(hash('sha256', $style->textContent, true));
        $scriptHash = 'sha256-' . base64_encode(hash('sha256', $script->textContent, true));
        self::assertStringContainsString($styleHash, $policy);
        self::assertStringContainsString($scriptHash, $policy);
    }

    public function testConflictingDefinitionsAreRejectedInsteadOfMerged(): void
    {
        $selection = ArchUnit::metrics(dirname(__DIR__, 2) . '/Fixtures/Layers');
        $first = $selection->customMetric(new MetricDefinition('custom.x', 'One', 'Description', 'count'), fn () => 1);
        $second = $selection->customMetric(new MetricDefinition('custom.x', 'Two', 'Description', 'count'), fn () => 2);
        $this->expectException(UserError::class);
        MetricReport::create()->withMetrics($first, $second)->render();
    }

    public static function fixture(): MetricReport
    {
        $fixture = dirname(__DIR__, 2) . '/Fixtures/Layers';
        $metric = ArchUnit::metrics($fixture)->forFiles()->inFile('src/Api/Endpoint.php')
            ->metric(StructuralMetric::MethodCount);

        return MetricReport::create()->withMetrics($metric)->withChecks($metric->should()->beBelow(1))
            ->withGraph(ArchUnit::graph($fixture)->collapseToFolders()->focus('src/Api'));
    }

    private static function html(string $html): DOMDocument
    {
        $document = new DOMDocument();
        self::assertTrue($document->loadHTML($html, LIBXML_NONET | LIBXML_NOERROR | LIBXML_NOWARNING));

        return $document;
    }
}
