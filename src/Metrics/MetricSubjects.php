<?php

declare(strict_types=1);

namespace ArchUnitPHP\Metrics;

use ArchUnitPHP\Common\Error\AnalysisDiagnostic;
use ArchUnitPHP\Common\Error\DiagnosticCode;
use ArchUnitPHP\Common\Error\UserError;
use ArchUnitPHP\Common\Extraction\ProjectAnalysis;
use ArchUnitPHP\Common\Extraction\StructureElement;
use ArchUnitPHP\Common\Extraction\StructureKind;
use ArchUnitPHP\Common\Projection\NamespaceIndex;
use ArchUnitPHP\Common\Projection\Edge;
use ArchUnitPHP\Common\Projection\DependencyEvidence;
use ArchUnitPHP\Common\Projection\GraphMappers;
use ArchUnitPHP\Common\Projection\GraphProjector;
use ArchUnitPHP\Common\Projection\GroupingProjector;
use ArchUnitPHP\Common\Projection\GroupingSource;
use ArchUnitPHP\Common\Projection\ImportKind;
use ArchUnitPHP\Common\Projection\MappedEdge;
use ArchUnitPHP\Common\Projection\NodeGrouping;
use ArchUnitPHP\Common\Projection\ProjectedGraph;
use ArchUnitPHP\Common\Projection\SymbolProjector;
use ArchUnitPHP\Common\Projection\TargetKind;

/** @internal Creates structural measurements from facts collected during the dependency traversal. */
final readonly class MetricSubjects
{
    private NamespaceIndex $namespaces;
    /** @var array<string, list<AnalysisDiagnostic>> */
    private array $diagnostics;
    /** @var array<string, list<Edge>> */
    private array $dependencies;

    public function __construct(private ProjectAnalysis $analysis, private bool $allowPartial = false)
    {
        $this->namespaces = new NamespaceIndex($analysis);
        $diagnostics = [];
        foreach ($analysis->diagnostics as $diagnostic) {
            if ($diagnostic->code !== DiagnosticCode::InvalidArchignorePattern) {
                $diagnostics[$diagnostic->location->path][] = $diagnostic;
            }
        }
        $this->diagnostics = $diagnostics;
        $dependencies = [];
        foreach ($analysis->graph as $edge) {
            $dependencies[$edge->source][] = $edge;
        }
        $this->dependencies = $dependencies;
    }

    /** @return list<MetricSubject> */
    public function collect(MetricScope $scope, ?NodeGrouping $grouping = null): array
    {
        return match ($scope) {
            MetricScope::Project => [$this->project()],
            MetricScope::File => $this->files(),
            MetricScope::NamespaceNode => $this->namespaces(),
            MetricScope::Type => $this->types(),
            MetricScope::Package => $this->packages(),
            MetricScope::Slice => $this->slices($grouping ?? throw new UserError('A slice scope requires a mapping.')),
        };
    }

    private function project(): MetricSubject
    {
        $elements = [];
        foreach ($this->analysis->factsByFile as $facts) {
            array_push($elements, ...$facts->structure);
        }

        return $this->subject(
            MetricScope::Project,
            '<project>',
            array_keys($this->analysis->factsByFile),
            array_keys($this->namespaces->filesByLabel),
            $elements,
        );
    }

    /** @return list<MetricSubject> */
    private function files(): array
    {
        $graph = GraphProjector::project($this->analysis->graph, GraphMappers::perInternalEdge());
        $coupling = $this->coupling($graph, array_keys($this->analysis->factsByFile));
        $subjects = [];
        foreach ($this->analysis->factsByFile as $path => $facts) {
            $subjects[] = $this->subject(
                MetricScope::File,
                $path,
                [$path],
                $this->namespaces->labelsByFile[$path],
                $facts->structure,
                coupling: $coupling->input($path, [$path]),
            );
        }

        return $subjects;
    }

    /** @return list<MetricSubject> */
    private function namespaces(): array
    {
        $coupling = $this->coupling(
            SymbolProjector::namespaces($this->analysis),
            array_keys($this->analysis->factsByFile),
        );
        $elementsByNamespace = [];
        foreach ($this->analysis->factsByFile as $facts) {
            foreach ($facts->structure as $element) {
                $elementsByNamespace[$this->namespaces->label($element->namespace)][] = $element;
            }
        }
        $subjects = [];
        foreach ($this->namespaces->filesByLabel as $label => $files) {
            $subjects[] = $this->subject(
                MetricScope::NamespaceNode,
                $label,
                $files,
                [$label],
                $elementsByNamespace[$label] ?? [],
                coupling: $coupling->input($label, $files),
                namespaceScoped: true,
            );
        }

        return $subjects;
    }

    /** @return list<MetricSubject> */
    private function packages(): array
    {
        $project = $this->analysis->source;
        $graph = GraphProjector::project(
            $this->analysis->graph,
            static function (Edge $edge) use ($project): ?MappedEdge {
                $name = $project->packageForFile($edge->source)->name ?? '<project>';
                $target = match ($edge->targetKind) {
                    TargetKind::ComposerPackage => 'composer-package:' . $edge->target,
                    TargetKind::InternalFile => $project->packageForFile($edge->target)->name ?? null,
                    default => null,
                };

                return $target === null ? null : new MappedEdge($name, $target);
            },
        );
        $coupling = $this->coupling($graph, array_keys($this->analysis->factsByFile));
        $subjects = [];
        foreach ($project->packages as $package) {
            $files = array_keys($package->files);
            $elements = [];
            $namespaces = [];
            foreach ($files as $file) {
                array_push($elements, ...$this->analysis->factsByFile[$file]->structure);
                foreach ($this->namespaces->labelsByFile[$file] as $namespace) {
                    $namespaces[$namespace] = true;
                }
            }
            $subjects[] = $this->subject(
                MetricScope::Package,
                $package->name,
                $files,
                array_keys($namespaces),
                $elements,
                coupling: $coupling->input($package->name, $files),
            );
        }
        usort($subjects, static fn (MetricSubject $a, MetricSubject $b): int => strcmp($a->name, $b->name));

        return $subjects;
    }

    /** @return list<MetricSubject> */
    private function slices(NodeGrouping $grouping): array
    {
        $projection = GroupingProjector::project($this->analysis, $grouping);
        $allFiles = [];
        foreach ($projection->groups as $group) {
            foreach ($group->files as $file) {
                $allFiles[$file] = true;
            }
        }
        $coupling = $this->coupling($projection->graph, array_keys($allFiles));
        $namespaceGrouping = $grouping->sourceKind() === GroupingSource::NamespaceName;
        $subjects = [];
        foreach ($projection->groups as $group) {
            $namespaces = [];
            $elements = [];
            $included = array_fill_keys($group->sourceLabels, true);
            foreach ($group->files as $file) {
                foreach ($this->namespaces->labelsByFile[$file] as $namespace) {
                    if (!$namespaceGrouping || isset($included[$namespace])) {
                        $namespaces[$namespace] = true;
                    }
                }
                foreach ($this->analysis->factsByFile[$file]->structure as $element) {
                    if (!$namespaceGrouping || isset($included[$this->namespaces->label($element->namespace)])) {
                        $elements[] = $element;
                    }
                }
            }
            $subjects[] = $this->subject(
                MetricScope::Slice,
                $group->name,
                $group->files,
                array_keys($namespaces),
                $elements,
                coupling: $coupling->input($group->name, $group->files),
                namespaceScoped: $namespaceGrouping,
            );
        }

        return $subjects;
    }

    /** @param list<string> $files */
    private function coupling(ProjectedGraph $graph, array $files): CouplingIndex
    {
        return new CouplingIndex(
            $graph,
            $files,
            $this->diagnostics,
            $this->allowPartial,
            $this->analysis->source->discoveryDiagnostics === [],
        );
    }

    /** @return list<MetricSubject> */
    private function types(): array
    {
        $names = [];
        $elementsByType = [];
        $filesByType = [];
        $namespacesByType = [];
        $cohesion = [];
        foreach ($this->analysis->factsByFile as $path => $facts) {
            foreach ($facts->cohesion as $input) {
                $cohesion[$this->typeKey($path, $input->type)] = new CohesionInput(
                    $input->properties,
                    $input->methodProperties,
                    $input->issues,
                );
            }
            foreach ($facts->structure as $element) {
                if ($element->ownerType === null) {
                    continue;
                }
                $key = $this->typeKey($path, $element->ownerType);
                $names[$key] ??= $element->ownerType;
                $elementsByType[$key][] = $element;
                $filesByType[$key][$path] = true;
                $namespacesByType[$key][$this->namespaces->label($element->namespace)] = true;
            }
        }
        $subjects = [];
        foreach ($names as $key => $name) {
            $subjects[] = $this->subject(
                MetricScope::Type,
                $name,
                array_keys($filesByType[$key]),
                array_keys($namespacesByType[$key]),
                $elementsByType[$key],
                $cohesion[$key] ?? null,
            );
        }
        usort($subjects, static fn (MetricSubject $a, MetricSubject $b): int => strcmp($a->name, $b->name)
            ?: strcmp($a->files[0] ?? '', $b->files[0] ?? ''));

        return $subjects;
    }

    private function typeKey(string $file, string $name): string
    {
        return strtolower($this->analysis->source->typeLabel($file, $name));
    }

    /**
     * @param list<string> $files
     * @param list<string> $namespaces
     * @param list<StructureElement> $elements
     */
    private function subject(
        MetricScope $scope,
        string $name,
        array $files,
        array $namespaces,
        array $elements,
        ?CohesionInput $cohesion = null,
        ?CouplingInput $coupling = null,
        bool $namespaceScoped = false,
    ): MetricSubject {
        sort($files, SORT_STRING);
        sort($namespaces, SORT_STRING);
        $counts = self::counts($files, $namespaces, $elements);
        $reason = $scope === MetricScope::Type && $counts[StructuralMetric::NamedTypeCount->value] !== 1
            ? 'The named type has ambiguous or duplicate declarations.' : null;
        $diagnostics = $this->analysis->source->discoveryDiagnostics;
        $sources = [];
        $dependencies = [];
        $packages = [];
        if ($scope === MetricScope::Package) {
            $packages[$name] = true;
        }
        $namespaceSet = array_fill_keys($namespaces, true);
        foreach ($files as $file) {
            $package = $this->analysis->source->packageForFile($file);
            if ($package !== null) {
                $packages[$package->name] = true;
            }
            array_push($diagnostics, ...($this->diagnostics[$file] ?? []));
            $sources[$file] = $this->analysis->sourceContents[$file];
            foreach ($this->dependencies[$file] ?? [] as $edge) {
                $items = array_values(array_filter(
                    $edge->evidence,
                    fn (DependencyEvidence $item): bool => $this->matchesEvidence(
                        $item,
                        $file,
                        $scope,
                        $name,
                        $namespaceScoped,
                        $namespaceSet,
                    ),
                ));
                if ($items !== []) {
                    $dependencies[] = count($items) === count($edge->evidence) ? $edge
                        : new Edge($edge->source, $edge->target, $edge->targetKind, $items);
                }
            }
        }
        $packageNames = array_keys($packages);
        sort($packageNames, SORT_STRING);

        return new MetricSubject(
            $scope,
            $name,
            $files,
            $namespaces,
            $counts,
            $diagnostics,
            $reason,
            $cohesion,
            $coupling,
            $sources,
            $dependencies,
            $packageNames,
        );
    }

    /** @param array<string, true> $namespaces */
    private function matchesEvidence(
        DependencyEvidence $item,
        string $file,
        MetricScope $scope,
        string $name,
        bool $namespaceScoped,
        array $namespaces,
    ): bool {
        if ($item->kind === ImportKind::Self) {
            return false;
        }
        if ($scope === MetricScope::Type) {
            return $item->sourceType !== null && strcasecmp($item->sourceType, $name) === 0;
        }
        if (!$namespaceScoped) {
            return true;
        }
        if ($item->sourceNamespace !== null) {
            return isset($namespaces[$this->namespaces->label($item->sourceNamespace)]);
        }
        $labels = $this->namespaces->labelsByFile[$file];

        return count($labels) === 1 && isset($namespaces[$labels[0]]);
    }

    /**
     * @param list<string> $files
     * @param list<string> $namespaces
     * @param list<StructureElement> $elements
     * @return array<string, int>
     */
    private static function counts(array $files, array $namespaces, array $elements): array
    {
        $keys = array_map(static fn (StructuralMetric $metric): string => $metric->value, StructuralMetric::cases());
        $counts = array_fill_keys($keys, 0);
        $counts[StructuralMetric::FileCount->value] = count($files);
        $counts[StructuralMetric::NamespaceCount->value] = count($namespaces);
        foreach ($elements as $element) {
            $metric = match ($element->kind) {
                StructureKind::ClassType => StructuralMetric::ClassCount,
                StructureKind::InterfaceType => StructuralMetric::InterfaceCount,
                StructureKind::TraitType => StructuralMetric::TraitCount,
                StructureKind::EnumType => StructuralMetric::EnumCount,
                StructureKind::AnonymousClass => StructuralMetric::AnonymousClassCount,
                StructureKind::Function => StructuralMetric::FunctionCount,
                StructureKind::Closure => StructuralMetric::ClosureCount,
                StructureKind::Method => StructuralMetric::MethodCount,
                StructureKind::Property => StructuralMetric::PropertyCount,
                StructureKind::PropertyHook => StructuralMetric::PropertyHookCount,
            };
            $counts[$metric->value]++;
            if ($element->kind->isNamedType()) {
                $counts[StructuralMetric::NamedTypeCount->value]++;
                if ($element->abstract) {
                    $counts[StructuralMetric::AbstractClassCount->value]++;
                }
                if ($element->conditional) {
                    $counts[StructuralMetric::ConditionalTypeCount->value]++;
                }
            } elseif ($element->kind === StructureKind::Function && $element->conditional) {
                $counts[StructuralMetric::ConditionalFunctionCount->value]++;
            }
        }

        return $counts;
    }
}
