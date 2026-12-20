<?php

declare(strict_types=1);

namespace ArchUnitPHP\Metrics;

use ArchUnitPHP\Common\Assertion\Violation;
use ArchUnitPHP\Common\Error\AnalysisDiagnostic;
use ArchUnitPHP\Common\Error\UserError;
use ArchUnitPHP\Common\Reporting\GraphReportData;
use ArchUnitPHP\Common\Reporting\TextEscaper;

/** @internal Renders immutable report data as an offline HTML document. */
final class MetricReportRenderer
{
    private const STYLE = <<<'CSS'
        :root{color-scheme:light;font:16px/1.5 system-ui,sans-serif;color:#14263a;background:#f1f5f9}
        body{max-width:90rem;margin:auto;padding:2rem clamp(1rem,3vw,3rem)}
        h1{font-size:clamp(1.7rem,3vw,2.4rem);line-height:1.15;margin:0 0 .4rem}h2{font-size:1.4rem}
        header{margin-bottom:2rem}section{background:white;border:1px solid #d5dee8;border-radius:.75rem;
          margin:1.25rem 0;padding:1.25rem}h2{margin:0 0 .8rem}
        .scroll{overflow-x:auto}table{width:100%;border-collapse:collapse;min-width:34rem}
        th,td{border-bottom:1px solid #e4e9ef;text-align:left;vertical-align:top;padding:.65rem .75rem}
        th{background:#e8eff6;font-weight:650}td{overflow-wrap:anywhere}tbody tr:last-child td{border-bottom:none}
        a{color:#1454a2}a:focus-visible,select:focus-visible{outline:2px solid #1454a2;outline-offset:3px}
        pre{white-space:pre-wrap;overflow-wrap:anywhere;font-size:.82rem;margin:.5rem 0}
        label{font-weight:600}select{font:inherit;padding:.45rem;max-width:100%;margin:0 .5rem}
        .muted{color:#475569}.unavailable{color:#8f2f28;font-weight:650}[hidden]{display:none!important}
        dl{margin:0}dt{font-weight:650}dd{margin:0 0 .75rem;color:#475569}
        CSS;

    private const SCRIPT = <<<'JS'
        (() => {
          const data = JSON.parse(document.getElementById('archunit-data').textContent);
          const control = document.getElementById('graph-focus');
          if (!control || !data.graph) return;
          const nodes = Array.from(document.querySelectorAll('[data-graph-node]'));
          const edges = Array.from(document.querySelectorAll('[data-graph-edge]'));
          const status = document.getElementById('graph-status');
          const refresh = () => {
            const focus = control.value;
            const visible = new Set(focus ? [focus] : nodes.map(row => row.dataset.graphNode));
            let shownEdges = 0;
            for (const edge of edges) {
              const matches = !focus || edge.dataset.source === focus || edge.dataset.target === focus;
              edge.hidden = !matches;
              if (matches) {
                shownEdges++;
                visible.add(edge.dataset.source);
                visible.add(edge.dataset.target);
              }
            }
            for (const node of nodes) node.hidden = !visible.has(node.dataset.graphNode);
            status.textContent = `${visible.size} of ${data.graph.nodes.length} nodes, ` +
              `${shownEdges} of ${data.graph.edges.length} dependencies`;
          };
          control.addEventListener('change', refresh);
          refresh();
        })();
        JS;

    /**
     * @param list<MetricResult> $results
     * @param list<Violation> $violations
     */
    public static function render(array $results, ?GraphReportData $graph, array $violations, int $checksRun): string
    {
        usort($results, static fn (MetricResult $a, MetricResult $b): int => strcmp($a->metric->id, $b->metric->id)
            ?: strcmp($a->subject->scope->value, $b->subject->scope->value)
            ?: strcmp($a->subject->name, $b->subject->name));
        usort($violations, static fn (Violation $a, Violation $b): int => $a->compare($b));
        $definitions = self::definitions($results);
        $diagnostics = self::diagnostics($results, $graph);

        $payload = [
            'definitions' => array_values(array_map(self::definitionData(...), $definitions)),
            'measurements' => array_map(static fn (MetricResult $result): array => [
                'metric' => $result->metric->id,
                'scope' => $result->subject->scope->value,
                'subject' => $result->subject->name,
                'files' => $result->subject->files,
                'packages' => $result->subject->packages,
                'value' => $result->measurement->value,
                'unavailableReason' => $result->measurement->reason,
            ], $results),
            'graph' => $graph,
            'diagnostics' => $diagnostics,
            'checksRun' => $checksRun,
            'violations' => $violations,
        ];
        $policy = "default-src 'none'; script-src 'sha256-" . base64_encode(hash('sha256', self::SCRIPT, true))
            . "'; style-src 'sha256-" . base64_encode(hash('sha256', self::STYLE, true))
            . "'; base-uri 'none'; form-action 'none'; connect-src 'none'";
        $lines = [
            '<!doctype html>', '<html lang="en">', '<head>', '<meta charset="utf-8">',
            '<meta name="viewport" content="width=device-width, initial-scale=1">',
            '<meta http-equiv="Content-Security-Policy" content="' . TextEscaper::html($policy) . '">',
            '<title>ArchUnitPHP architecture report</title>', '<style>' . self::STYLE . '</style>',
            '</head><body>', '<header><h1>Architecture report</h1>',
            '<p class="muted">' . count($results)
                . (count($results) === 1 ? ' metric measurement · ' : ' metric measurements · ')
                . count($diagnostics)
                . (count($diagnostics) === 1 ? ' extraction diagnostic' : ' extraction diagnostics')
                . '</p></header>',
            '<main>',
        ];
        array_push($lines, ...self::metrics($results, $definitions));
        if ($graph !== null) {
            array_push($lines, ...self::graph($graph));
        }
        if ($checksRun > 0) {
            array_push($lines, ...self::checks($violations, $checksRun));
        }
        array_push($lines, ...self::diagnosticSection($diagnostics));
        $lines[] = '</main>';
        $lines[] = '<script id="archunit-data" type="application/json">' . self::json($payload) . '</script>';
        $lines[] = '<script>' . self::SCRIPT . '</script>';
        $lines[] = '</body></html>';

        return implode("\n", $lines) . "\n";
    }

    /**
     * @param list<MetricResult> $results
     * @return array<string, MetricDefinition>
     */
    private static function definitions(array $results): array
    {
        $definitions = [];
        foreach ($results as $result) {
            $id = $result->metric->id;
            if (isset($definitions[$id]) && $definitions[$id] != $result->metric) {
                throw new UserError('Conflicting metric definitions in report: ' . $id);
            }
            $definitions[$id] = $result->metric;
        }
        ksort($definitions, SORT_STRING);

        return $definitions;
    }

    /** @return array{id: string, label: string, description: string, unit: string} */
    private static function definitionData(MetricDefinition $definition): array
    {
        return ['id' => $definition->id, 'label' => $definition->label, 'description' => $definition->description,
            'unit' => $definition->unit];
    }

    /**
     * @param list<MetricResult> $results
     * @return list<AnalysisDiagnostic>
     */
    private static function diagnostics(array $results, ?GraphReportData $graph): array
    {
        $unique = [];
        foreach ($results as $result) {
            foreach ($result->subject->diagnostics as $diagnostic) {
                $unique[self::json($diagnostic)] = $diagnostic;
            }
        }
        foreach ($graph->diagnostics ?? [] as $diagnostic) {
            $unique[self::json($diagnostic)] = $diagnostic;
        }
        $diagnostics = array_values($unique);
        usort($diagnostics, static fn (AnalysisDiagnostic $a, AnalysisDiagnostic $b): int => $a->compare($b));

        return $diagnostics;
    }

    /**
     * @param list<MetricResult> $results
     * @param array<string, MetricDefinition> $definitions
     * @return list<string>
     */
    private static function metrics(array $results, array $definitions): array
    {
        $lines = ['<section id="metrics"><h2>Measurements</h2>'];
        if ($results === []) {
            return [...$lines, '<p>No metric measurements.</p></section>'];
        }
        $ids = [];
        foreach (array_keys($definitions) as $index => $key) {
            $ids[$key] = 'metric-' . $index;
        }
        $lines[] = '<div class="scroll"><table><thead><tr><th>Metric</th><th>Scope</th>'
            . '<th>Subject</th><th>Value</th><th>Unit</th></tr></thead><tbody>';
        foreach ($results as $result) {
            $measurement = $result->measurement;
            $value = $measurement->value === null
                ? '<span class="unavailable">Unavailable</span><br>' . self::text($measurement->reason ?? '')
                : self::json($measurement->value);
            $lines[] = '<tr><td><a href="#' . $ids[$result->metric->id] . '">' . self::text($result->metric->label)
                . '</a></td><td>' . $result->subject->scope->value . '</td><td>' . self::text($result->subject->name)
                . '</td><td>' . $value . '</td><td>' . self::text($result->metric->unit) . '</td></tr>';
        }
        $lines[] = '</tbody></table></div></section>';
        $lines[] = '<section id="definitions"><h2>Metric definitions</h2><dl>';
        foreach ($definitions as $key => $definition) {
            $lines[] = '<dt id="' . $ids[$key] . '">' . self::text($definition->label) . '</dt><dd>'
                . self::text($definition->description) . ' <span class="muted">(' . self::text($key) . ')</span></dd>';
        }
        $lines[] = '</dl></section>';

        return $lines;
    }

    /** @return list<string> */
    private static function graph(GraphReportData $graph): array
    {
        $lines = ['<section id="graph"><h2>Dependency graph</h2>',
            '<p class="muted">' . self::text($graph->projection) . ' projection</p>',
            '<label for="graph-focus">Focus node</label><select id="graph-focus"><option value="">All nodes</option>'];
        $ids = [];
        $labels = [];
        foreach ($graph->nodes as $index => $node) {
            $id = 'node-' . $index;
            if (isset($ids[$node['id']])) {
                throw new UserError('Duplicate graph report node.');
            }
            $ids[$node['id']] = $id;
            $labels[$node['id']] = self::text($node['label']);
            $lines[] = '<option value="' . $id . '">' . $labels[$node['id']] . '</option>';
        }
        $lines[] = '</select><span id="graph-status" class="muted" aria-live="polite">'
            . count($graph->nodes) . ' nodes, ' . count($graph->edges) . ' dependencies</span>';
        $lines[] = '<h3>Nodes</h3><div class="scroll"><table><thead><tr><th>Node</th><th>Kind</th>'
            . '<th>Files</th></tr></thead><tbody>';
        foreach ($graph->nodes as $node) {
            $id = $ids[$node['id']];
            $lines[] = '<tr id="' . $id . '" data-graph-node="' . $id . '"><td>' . $labels[$node['id']]
                . '</td><td>' . self::text($node['kind']) . '</td><td>'
                . implode('<br>', array_map(self::text(...), $node['files'])) . '</td></tr>';
        }
        $lines[] = '</tbody></table></div><h3>Dependencies</h3><div class="scroll"><table><thead><tr>'
            . '<th>Source</th><th>Target</th><th>Evidence</th></tr></thead><tbody>';
        foreach ($graph->edges as $edge) {
            $source = $ids[$edge['source']] ?? throw new UserError('Unknown graph report source node.');
            $target = $ids[$edge['target']] ?? throw new UserError('Unknown graph report target node.');
            $lines[] = '<tr data-graph-edge data-source="' . $source . '" data-target="' . $target . '"><td><a href="#'
                . $source . '">' . $labels[$edge['source']] . '</a></td><td><a href="#' . $target . '">'
                . $labels[$edge['target']] . '</a></td><td><details><summary>Reference evidence</summary><pre>'
                . TextEscaper::html(self::json($edge['evidence'], true)) . '</pre></details></td></tr>';
        }
        $lines[] = '</tbody></table></div></section>';

        return $lines;
    }

    /**
     * @param list<Violation> $violations
     * @return list<string>
     */
    private static function checks(array $violations, int $checksRun): array
    {
        $lines = ['<section id="checks"><h2>Architecture checks</h2><p>' . count($violations)
            . (count($violations) === 1 ? ' violation from ' : ' violations from ')
            . $checksRun . ($checksRun === 1 ? ' check.</p>' : ' checks.</p>')];
        foreach ($violations as $violation) {
            $reason = $violation->rule->rationale === null ? ''
                : '<p>Because ' . self::text($violation->rule->rationale) . '</p>';
            $lines[] = '<details><summary>' . self::text($violation->rule->id) . ' · ' . self::text($violation->kind())
                . '</summary>' . $reason . '<pre>' . TextEscaper::html(self::json($violation, true))
                . '</pre></details>';
        }
        $lines[] = '</section>';

        return $lines;
    }

    /**
     * @param list<AnalysisDiagnostic> $diagnostics
     * @return list<string>
     */
    private static function diagnosticSection(array $diagnostics): array
    {
        $lines = ['<section id="diagnostics"><h2>Extraction diagnostics</h2>'];
        if ($diagnostics === []) {
            return [...$lines, '<p>No extraction diagnostics.</p></section>'];
        }
        $lines[] = '<div class="scroll"><table><thead><tr><th>Code</th><th>Location</th><th>Detail</th></tr>'
            . '</thead><tbody>';
        foreach ($diagnostics as $diagnostic) {
            $location = $diagnostic->location->path . ':' . ($diagnostic->location->line ?? '?');
            $lines[] = '<tr><td>' . self::text($diagnostic->code->value) . '</td><td>' . self::text($location)
                . '</td><td>' . self::text($diagnostic->detail ?? '') . '</td></tr>';
        }
        $lines[] = '</tbody></table></div></section>';

        return $lines;
    }

    private static function text(string $value): string
    {
        return TextEscaper::html(TextEscaper::visible($value));
    }

    private static function json(mixed $value, bool $pretty = false): string
    {
        $flags = JSON_THROW_ON_ERROR | JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT
            | JSON_UNESCAPED_SLASHES | JSON_PRESERVE_ZERO_FRACTION;

        return json_encode($value, $flags | ($pretty ? JSON_PRETTY_PRINT : 0));
    }
}
