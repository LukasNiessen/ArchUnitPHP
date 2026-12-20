<?php

declare(strict_types=1);

namespace ArchUnitPHP\Common\Extraction;

use ArchUnitPHP\Common\Error\AnalysisDiagnostic;
use ArchUnitPHP\Common\Error\DiagnosticCode;
use ArchUnitPHP\Common\Error\SourceError;
use ArchUnitPHP\Common\FluentApi\CheckOptions;
use ArchUnitPHP\Common\Logging\CheckLog;
use ArchUnitPHP\Common\Logging\LogEvent;
use ArchUnitPHP\Common\Projection\DependencyEvidence;
use ArchUnitPHP\Common\Projection\Edge;
use ArchUnitPHP\Common\Projection\Graph;
use ArchUnitPHP\Common\Projection\ImportKind;
use ArchUnitPHP\Common\Projection\TargetKind;
use ArchUnitPHP\Common\Source\ProjectLocator;
use ArchUnitPHP\Common\Source\ProjectSource;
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
        ?CheckOptions $checkOptions = null,
    ): ProjectAnalysis {
        clearstatcache(true);
        $options ??= new AnalysisOptions();
        CheckLog::write($checkOptions, LogEvent::DiscoveryStarted);
        $source = (new ProjectLocator())->locate(
            $location,
            $options->sourceRoots,
            $options->includeDev,
            $options->workspaceRoots,
        );
        $snapshot = SourceSnapshot::capture($source);
        CheckLog::write($checkOptions, LogEvent::DiscoveryCompleted, ['files' => count($snapshot->contents)]);
        $includes = new IncludeResolver($source, $options->workingDirectory, $options->includePath);
        $packages = new InstalledPackages($source, $this->extractor);
        $extensions = get_loaded_extensions();
        sort($extensions, SORT_STRING);
        $key = hash('sha256', serialize([$snapshot->fingerprint, $options, PHP_VERSION, $extensions]));
        $cached = $cache?->find($key, $packages, $includes);
        if ($cached !== null) {
            CheckLog::write($checkOptions, LogEvent::CacheHit, ['edges' => count($cached->graph)]);
            return $cached;
        }
        CheckLog::write($checkOptions, LogEvent::CacheMiss);

        $facts = [];
        CheckLog::write($checkOptions, LogEvent::ParseStarted, ['files' => count($snapshot->contents)]);
        foreach ($snapshot->contents as $path => $contents) {
            CheckLog::write($checkOptions, LogEvent::ParseFile, ['path' => $path]);
            $facts[$path] = $this->extractor->extract($path, $contents);
        }
        CheckLog::write($checkOptions, LogEvent::ParseCompleted, ['files' => count($facts)]);
        CheckLog::write($checkOptions, LogEvent::ResolutionStarted);

        $symbols = $source->isWorkspace()
            ? new WorkspaceSymbolResolver($source, $facts, $options->includeDev)
            : new SymbolResolver($facts, new ComposerAutoloadIndex($source->manifest, $facts, $options->includeDev));
        $targets = new TargetClassifier(PlatformSymbols::fromRuntime(), $packages);

        $diagnostics = $source->discoveryDiagnostics;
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
        $graph = new Graph($this->edges($source, $facts, $symbols, $includes, $targets, $diagnostics, $includeResults));
        usort($diagnostics, static fn (AnalysisDiagnostic $a, AnalysisDiagnostic $b): int => $a->compare($b));
        CheckLog::write($checkOptions, LogEvent::ResolutionCompleted, [
            'edges' => count($graph),
            'diagnostics' => count($diagnostics),
        ]);

        $analysis = new ProjectAnalysis($source, $facts, $graph, $snapshot->contents, $diagnostics);
        $cache?->remember(new CachedAnalysis($analysis, $key, $packages, $includeResults));
        if ($cache !== null) {
            CheckLog::write($checkOptions, LogEvent::CacheStored, ['edges' => count($graph)]);
        }

        return $analysis;
    }

    /**
     * @param array<string, FileFacts> $facts
     * @param list<AnalysisDiagnostic> $diagnostics
     * @param list<IncludeResolution> $includeResults
     * @return Generator<int, Edge>
     */
    private function edges(
        ProjectSource $project,
        array $facts,
        SymbolLookup $symbols,
        IncludeResolver $includes,
        TargetClassifier $targets,
        array &$diagnostics,
        array &$includeResults,
    ): Generator {
        foreach ($facts as $path => $file) {
            yield new Edge($path, $path, TargetKind::InternalFile, [new DependencyEvidence(ImportKind::Self)]);
            foreach ($file->references as $reference) {
                $target = $targets->symbol($symbols->resolve($reference));
                yield $this->edge($project, $reference, $target, $diagnostics);
            }
            foreach ($file->includes as $reference) {
                $resolution = $includes->resolve($reference);
                $includeResults[] = $resolution;
                $target = $targets->include($resolution);
                yield $this->edge($project, $reference, $target, $diagnostics);
            }
            foreach ($file->diagnostics as $diagnostic) {
                $diagnostics[] = $diagnostic;
                yield new Edge($path, $diagnostic->code->value, TargetKind::Unresolved, [
                    new DependencyEvidence(
                        $diagnostic->kind,
                        $diagnostic->location->line,
                        sourcePackage: $project->packageForFile($path)?->name,
                    ),
                ]);
            }
        }
    }

    /** @param list<AnalysisDiagnostic> $diagnostics */
    private function edge(
        ProjectSource $project,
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
            $targetPackage = $target->kind === TargetKind::InternalFile
                ? $project->packageForFile($target->identity)?->name : null;

            return new Edge($source->path, $target->identity, $target->kind, [
                new DependencyEvidence(
                    $kind,
                    $source->line,
                    $target->symbol,
                    $reference->sourceType,
                    $targetType,
                    $reference->sourceNamespace,
                    $targetNamespace,
                    $project->packageForFile($source->path)?->name,
                    $targetPackage,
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
