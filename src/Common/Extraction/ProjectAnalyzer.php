<?php

declare(strict_types=1);

namespace ArchUnitPHP\Common\Extraction;

use ArchUnitPHP\Common\Error\AnalysisDiagnostic;
use ArchUnitPHP\Common\Error\DiagnosticCode;
use ArchUnitPHP\Common\Error\SourceError;
use ArchUnitPHP\Common\Projection\DependencyEvidence;
use ArchUnitPHP\Common\Projection\Edge;
use ArchUnitPHP\Common\Projection\Graph;
use ArchUnitPHP\Common\Projection\ImportKind;
use ArchUnitPHP\Common\Projection\TargetKind;
use ArchUnitPHP\Common\Source\ProjectLocator;
use ArchUnitPHP\Common\Source\SourceSnapshot;
use Generator;
use InvalidArgumentException;

/** @internal */
final readonly class ProjectAnalyzer
{
    private AstExtractor $extractor;

    public function __construct()
    {
        $this->extractor = new AstExtractor();
    }

    public function analyze(
        ?string $location = null,
        ?AnalysisOptions $options = null,
        ?GraphCache $cache = null,
    ): ProjectAnalysis {
        clearstatcache(true);
        $options ??= new AnalysisOptions();
        $source = (new ProjectLocator())->locate($location, $options->sourceRoots, $options->includeDev);
        $snapshot = SourceSnapshot::capture($source);
        $includes = new IncludeResolver($source, $options->workingDirectory, $options->includePath);
        $packages = new InstalledPackages($source, $this->extractor);
        $extensions = get_loaded_extensions();
        sort($extensions, SORT_STRING);
        $key = hash('sha256', serialize([$snapshot->fingerprint, $options, PHP_VERSION, $extensions]));
        $cached = $cache?->find($key, $packages, $includes);
        if ($cached !== null) {
            return $cached;
        }

        $facts = [];
        foreach ($snapshot->contents as $path => $contents) {
            $facts[$path] = $this->extractor->extract($path, $contents);
        }

        $autoload = new ComposerAutoloadIndex($source->manifest, $facts, $options->includeDev);
        $symbols = new SymbolResolver($facts, $autoload);
        $targets = new TargetClassifier(PlatformSymbols::fromRuntime(), $packages);

        $diagnostics = [];
        foreach ($facts as $file) {
            foreach ($file->declarations as $declaration) {
                if ($declaration->typeDetails?->conditional === true) {
                    $diagnostics[] = new AnalysisDiagnostic(
                        DiagnosticCode::ConditionalDeclaration,
                        $declaration->location,
                        ImportKind::Declaration,
                        $declaration->name,
                    );
                }
            }
        }
        foreach ($symbols->duplicateDeclarations() as $declaration) {
            $diagnostics[] = new AnalysisDiagnostic(
                DiagnosticCode::DuplicateDeclaration,
                $declaration->location,
                ImportKind::Declaration,
                $declaration->name,
            );
        }
        $includeResults = [];
        $graph = new Graph($this->edges($facts, $symbols, $includes, $targets, $diagnostics, $includeResults));
        usort($diagnostics, static fn (AnalysisDiagnostic $a, AnalysisDiagnostic $b): int => $a->compare($b));

        $analysis = new ProjectAnalysis($source, $facts, $graph, $snapshot->contents, $diagnostics);
        $cache?->remember(new CachedAnalysis($analysis, $key, $packages, $includeResults));

        return $analysis;
    }

    /**
     * @param array<string, FileFacts> $facts
     * @param list<AnalysisDiagnostic> $diagnostics
     * @param list<IncludeResolution> $includeResults
     * @return Generator<int, Edge>
     */
    private function edges(
        array $facts,
        SymbolResolver $symbols,
        IncludeResolver $includes,
        TargetClassifier $targets,
        array &$diagnostics,
        array &$includeResults,
    ): Generator {
        foreach ($facts as $path => $file) {
            yield new Edge($path, $path, TargetKind::InternalFile, [new DependencyEvidence(ImportKind::Self)]);
            foreach ($file->references as $reference) {
                $target = $targets->symbol($symbols->resolve($reference));
                yield $this->edge($reference, $target, $diagnostics);
            }
            foreach ($file->includes as $reference) {
                $resolution = $includes->resolve($reference);
                $includeResults[] = $resolution;
                $target = $targets->include($resolution);
                yield $this->edge($reference, $target, $diagnostics);
            }
            foreach ($file->diagnostics as $diagnostic) {
                $diagnostics[] = $diagnostic;
                yield new Edge($path, $diagnostic->code->value, TargetKind::Unresolved, [
                    new DependencyEvidence($diagnostic->kind, $diagnostic->location->line),
                ]);
            }
        }
    }

    /** @param list<AnalysisDiagnostic> $diagnostics */
    private function edge(
        SymbolReference|IncludeReference $reference,
        DependencyTarget $target,
        array &$diagnostics,
    ): Edge {
        $source = $reference->location;
        $kind = $reference instanceof SymbolReference ? $reference->importKind : $reference->kind;
        if ($target->diagnostic !== null) {
            $diagnostics[] = new AnalysisDiagnostic(
                $target->diagnostic,
                $source,
                $kind,
                $target->symbol ?? $target->identity,
            );
        }

        try {
            $targetType = $reference instanceof SymbolReference && $reference->kind === SymbolKind::Type
                && $target->kind === TargetKind::InternalFile ? $target->symbol : null;
            $targetNamespace = null;
            if ($target->kind === TargetKind::InternalFile && $target->symbol !== null) {
                $separator = strrpos($target->symbol, '\\');
                $targetNamespace = $separator === false ? '' : substr($target->symbol, 0, $separator);
            }

            return new Edge($source->path, $target->identity, $target->kind, [
                new DependencyEvidence(
                    $kind,
                    $source->line,
                    $target->symbol,
                    $reference->sourceType,
                    $targetType,
                    $reference->sourceNamespace,
                    $targetNamespace,
                ),
            ]);
        } catch (InvalidArgumentException $error) {
            throw new SourceError(
                'Cannot represent extracted dependency evidence.',
                $source->path,
                $error,
                $source->line,
            );
        }
    }
}
