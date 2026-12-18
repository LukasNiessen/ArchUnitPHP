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
use ArchUnitPHP\Common\Source\SourceLocation;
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

    public function analyze(?string $location = null, ?AnalysisOptions $options = null): ProjectAnalysis
    {
        $options ??= new AnalysisOptions();
        $source = (new ProjectLocator())->locate($location, $options->sourceRoots, $options->includeDev);
        $facts = [];
        foreach ($source->paths() as $path) {
            $facts[$path] = $this->extractor->extract($path, $source->read($path));
        }

        $autoload = new ComposerAutoloadIndex($source->manifest, $facts, $options->includeDev);
        $symbols = new SymbolResolver($facts, $autoload);
        $includes = new IncludeResolver($source, $options->workingDirectory, $options->includePath);
        $packages = new InstalledPackages($source, $this->extractor);
        $targets = new TargetClassifier(PlatformSymbols::fromRuntime(), $packages);

        $diagnostics = [];
        foreach ($symbols->duplicateDeclarations() as $declaration) {
            $diagnostics[] = new AnalysisDiagnostic(
                DiagnosticCode::DuplicateDeclaration,
                $declaration->location,
                ImportKind::Declaration,
                $declaration->name,
            );
        }
        $graph = new Graph($this->edges($facts, $symbols, $includes, $targets, $diagnostics));
        usort($diagnostics, static fn (AnalysisDiagnostic $a, AnalysisDiagnostic $b): int => $a->compare($b));

        return new ProjectAnalysis($source, $facts, $graph, $diagnostics);
    }

    /**
     * @param array<string, FileFacts> $facts
     * @param list<AnalysisDiagnostic> $diagnostics
     * @return Generator<int, Edge>
     */
    private function edges(
        array $facts,
        SymbolResolver $symbols,
        IncludeResolver $includes,
        TargetClassifier $targets,
        array &$diagnostics,
    ): Generator {
        foreach ($facts as $path => $file) {
            yield new Edge($path, $path, TargetKind::InternalFile, [new DependencyEvidence(ImportKind::Self)]);
            foreach ($file->references as $reference) {
                $target = $targets->symbol($symbols->resolve($reference));
                yield $this->edge($reference->location, $reference->importKind, $target, $diagnostics);
            }
            foreach ($file->includes as $reference) {
                $target = $targets->include($includes->resolve($reference));
                yield $this->edge($reference->location, $reference->kind, $target, $diagnostics);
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
        SourceLocation $source,
        ImportKind $kind,
        DependencyTarget $target,
        array &$diagnostics,
    ): Edge {
        if ($target->diagnostic !== null) {
            $diagnostics[] = new AnalysisDiagnostic(
                $target->diagnostic,
                $source,
                $kind,
                $target->symbol ?? $target->identity,
            );
        }

        try {
            return new Edge($source->path, $target->identity, $target->kind, [
                new DependencyEvidence($kind, $source->line, $target->symbol),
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
