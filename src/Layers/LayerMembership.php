<?php

declare(strict_types=1);

namespace ArchUnitPHP\Layers;

use ArchUnitPHP\Common\Error\UserError;
use ArchUnitPHP\Common\Extraction\ProjectAnalysis;
use ArchUnitPHP\Common\Projection\NamespaceIndex;

/** @internal Assigns parsed source scopes to disjoint named layers. */
final readonly class LayerMembership
{
    private NamespaceIndex $namespaces;
    /** @var array<string, list<string>> */
    private array $filesByLayer;
    /** @var array<string, list<string>> */
    private array $layersByFile;

    /** @param list<LayerDefinition> $definitions */
    public function __construct(ProjectAnalysis $analysis, private array $definitions)
    {
        $this->namespaces = new NamespaceIndex($analysis);
        $filesByLayer = [];
        $layersByFile = [];
        foreach ($analysis->factsByFile as $file => $facts) {
            $members = [];
            foreach ($facts->namespaces as $namespace) {
                $layer = $this->layerOf($file, $namespace, null);
                if ($layer !== null) {
                    $members["\0" . $layer] = $layer;
                }
            }
            foreach ($facts->declarations as $declaration) {
                if (!$declaration->kind->isType()) {
                    continue;
                }
                $separator = strrpos($declaration->name, '\\');
                $namespace = $separator === false ? '' : substr($declaration->name, 0, $separator);
                $layer = $this->layerOf($file, $namespace, $declaration->name);
                if ($layer !== null) {
                    $members["\0" . $layer] = $layer;
                }
            }
            ksort($members, SORT_STRING);
            $layersByFile[$file] = array_values($members);
            foreach ($members as $key => $layer) {
                $filesByLayer[$key][] = $file;
            }
        }
        foreach ($filesByLayer as &$files) {
            sort($files, SORT_STRING);
        }
        unset($files);
        $this->filesByLayer = $filesByLayer;
        $this->layersByFile = $layersByFile;
    }

    public function layerOf(string $file, string $namespace, ?string $type): ?string
    {
        $label = $this->namespaces->label($namespace);
        $matched = null;
        foreach ($this->definitions as $definition) {
            if (!$definition->selector->matches($file, $label, $type)) {
                continue;
            }
            if ($matched !== null) {
                throw new UserError(sprintf(
                    'Overlapping layers "%s" and "%s" contain %s in %s.',
                    $matched,
                    $definition->name,
                    $type ?? $label,
                    $file,
                ));
            }
            $matched = $definition->name;
        }

        return $matched;
    }

    /** @return list<string> */
    public function files(string $layer): array
    {
        return $this->filesByLayer["\0" . $layer] ?? [];
    }

    /** @return list<string> */
    public function layers(string $file): array
    {
        return $this->layersByFile[$file] ?? [];
    }
}
