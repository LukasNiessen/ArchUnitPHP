<?php

declare(strict_types=1);

namespace ArchUnitPHP\Graph;

use ArchUnitPHP\Common\Reporting\TextEscaper;

final class GraphRenderer
{
    public static function render(GraphSnapshot $graph, GraphFormat $format): string
    {
        return match ($format) {
            GraphFormat::Dot, GraphFormat::Mermaid, GraphFormat::D2 => self::diagram($graph, $format),
            GraphFormat::Csv => self::csv($graph),
            GraphFormat::Json => self::json($graph, true) . "\n",
            GraphFormat::Html => self::html($graph),
        };
    }

    private static function diagram(GraphSnapshot $graph, GraphFormat $format): string
    {
        $lines = match ($format) {
            GraphFormat::Dot => ['digraph dependencies {'],
            GraphFormat::Mermaid => ['flowchart LR'],
            default => ['direction: right'],
        };
        $ids = [];
        foreach ($graph->nodes as $index => $node) {
            $id = 'n' . $index;
            $ids[$node->id] = $id;
            $label = TextEscaper::quoted($node->label);
            $lines[] = match ($format) {
                GraphFormat::Dot => '  ' . $id . ' [label=' . $label . '];',
                GraphFormat::Mermaid => '  ' . $id . '["' . TextEscaper::mermaid($node->label) . '"]',
                default => $id . ': ' . $label,
            };
        }
        foreach ($graph->edges as $edge) {
            $source = $ids[$edge->source];
            $target = $ids[$edge->target];
            $kinds = self::kinds($edge);
            $label = TextEscaper::quoted($kinds);
            $lines[] = match ($format) {
                GraphFormat::Dot => '  ' . $source . ' -> ' . $target . ' [label=' . $label . '];',
                GraphFormat::Mermaid => '  ' . $source . ' -->|"' . TextEscaper::mermaid($kinds) . '"| ' . $target,
                default => $source . ' -> ' . $target . ': ' . $label,
            };
        }
        if ($format === GraphFormat::Dot) {
            $lines[] = '}';
        }

        return implode("\n", $lines) . "\n";
    }

    private static function kinds(SnapshotEdge $edge): string
    {
        $kinds = [];
        foreach ($edge->evidence as $original) {
            foreach ($original->importKinds as $kind) {
                $kinds[$kind->value] = true;
            }
        }
        ksort($kinds, SORT_STRING);

        return implode(', ', array_keys($kinds));
    }

    private static function csv(GraphSnapshot $graph): string
    {
        $rows = [
            ['record', 'id', 'label', 'kind', 'source', 'target', 'data'],
            ['metadata', '', '', '', '', '', self::json($graph->metadata)],
        ];
        foreach ($graph->nodes as $node) {
            $rows[] = ['node', $node->id, $node->label, $node->kind->value, '', '', self::json($node->files)];
        }
        foreach ($graph->edges as $edge) {
            $rows[] = ['edge', '', '', self::kinds($edge), $edge->source, $edge->target,
                self::json($edge->jsonSerialize()['evidence'])];
        }

        return implode("\r\n", array_map(
            static fn (array $row): string => implode(',', array_map(TextEscaper::csv(...), $row)),
            $rows,
        )) . "\r\n";
    }

    private static function html(GraphSnapshot $graph): string
    {
        $lines = [
            '<!doctype html>',
            '<html lang="en">',
            '<head>',
            '<meta charset="utf-8">',
            '<meta name="viewport" content="width=device-width, initial-scale=1">',
            '<meta http-equiv="Content-Security-Policy" content="default-src \'none\'; style-src \'unsafe-inline\'; '
                . 'base-uri \'none\'; form-action \'none\'">',
            '<title>ArchUnitPHP dependency graph</title>',
            '<style>body{font:16px system-ui,sans-serif;max-width:80rem;margin:auto;padding:2rem;color:#172237}'
                . 'h1,h2{line-height:1.2}table{border-collapse:collapse;width:100%;margin:1rem 0 2rem}'
                . 'th,td{text-align:left;padding:.6rem;vertical-align:top;border-bottom:1px solid #d5dce5}'
                . 'th{background:#edf1f6}pre{white-space:pre-wrap;overflow-wrap:anywhere}a{color:#1454a2}</style>',
            '</head><body>',
            '<h1>ArchUnitPHP dependency graph</h1>',
            '<p>' . count($graph->nodes) . (count($graph->nodes) === 1 ? ' node, ' : ' nodes, ')
                . count($graph->edges) . (count($graph->edges) === 1 ? ' dependency.</p>' : ' dependencies.</p>'),
            '<h2>Nodes</h2>',
            '<table><thead><tr><th>Label</th><th>Kind</th><th>Files</th></tr></thead><tbody>',
        ];
        $ids = [];
        $labels = [];
        foreach ($graph->nodes as $index => $node) {
            $id = 'n' . $index;
            $ids[$node->id] = $id;
            $label = TextEscaper::html(TextEscaper::visible($node->label));
            $labels[$node->id] = $label;
            $files = implode('<br>', array_map(
                static fn (string $file): string => TextEscaper::html(TextEscaper::visible($file)),
                $node->files,
            ));
            $lines[] = '<tr id="' . $id . '"><td>' . $label . '</td><td>' . $node->kind->value
                . '</td><td>' . $files . '</td></tr>';
        }
        $lines[] = '</tbody></table>';
        $lines[] = '<h2>Dependencies</h2>';
        $lines[] = '<table><thead><tr><th>Source</th><th>Target</th><th>Evidence</th></tr></thead><tbody>';
        foreach ($graph->edges as $edge) {
            $source = '<a href="#' . $ids[$edge->source] . '">' . $labels[$edge->source] . '</a>';
            $target = '<a href="#' . $ids[$edge->target] . '">' . $labels[$edge->target] . '</a>';
            $evidence = TextEscaper::html(self::json($edge->jsonSerialize()['evidence'], true));
            $lines[] = '<tr><td>' . $source . '</td><td>' . $target . '</td><td><pre>' . $evidence . '</pre></td></tr>';
        }
        $lines[] = '</tbody></table>';
        $lines[] = '<h2>Analysis metadata</h2><pre>' . TextEscaper::html(self::json($graph->metadata, true)) . '</pre>';
        $lines[] = '</body></html>';

        return implode("\n", $lines) . "\n";
    }

    private static function json(mixed $value, bool $pretty = false): string
    {
        $flags = JSON_THROW_ON_ERROR | JSON_UNESCAPED_SLASHES;

        return json_encode($value, $flags | ($pretty ? JSON_PRETTY_PRINT : 0));
    }
}
