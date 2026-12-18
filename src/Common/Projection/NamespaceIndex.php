<?php

declare(strict_types=1);

namespace ArchUnitPHP\Common\Projection;

use ArchUnitPHP\Common\Extraction\ProjectAnalysis;

/** @internal Namespace membership from the shared parser facts. */
final readonly class NamespaceIndex
{
    public const GLOBAL = '<global>';

    /** @var array<string, string> */
    private array $labels;
    /** @var array<string, list<string>> */
    public array $filesByLabel;
    /** @var array<string, list<string>> */
    public array $labelsByFile;

    public function __construct(ProjectAnalysis $analysis)
    {
        $spellings = [];
        foreach ($analysis->factsByFile as $facts) {
            foreach ($facts->namespaces as $namespace) {
                $spellings[] = $namespace;
            }
        }
        sort($spellings, SORT_STRING);
        $labels = [];
        foreach ($spellings as $namespace) {
            $labels[strtolower($namespace)] ??= $namespace === '' ? self::GLOBAL : $namespace;
        }
        $this->labels = $labels;

        $filesByLabel = [];
        $labelsByFile = [];
        foreach ($analysis->factsByFile as $path => $facts) {
            $members = [];
            foreach ($facts->namespaces as $namespace) {
                $members[$this->label($namespace)] = true;
            }
            ksort($members, SORT_STRING);
            $labelsByFile[$path] = array_keys($members);
            foreach ($labelsByFile[$path] as $label) {
                $filesByLabel[$label][] = $path;
            }
        }
        ksort($filesByLabel, SORT_STRING);
        ksort($labelsByFile, SORT_STRING);
        foreach ($filesByLabel as &$files) {
            sort($files, SORT_STRING);
        }
        unset($files);
        $this->filesByLabel = $filesByLabel;
        $this->labelsByFile = $labelsByFile;
    }

    public function label(string $namespace): string
    {
        return $this->labels[strtolower($namespace)] ?? ($namespace === '' ? self::GLOBAL : $namespace);
    }
}
