<?php

declare(strict_types=1);

namespace ArchUnitPHP\Namespaces;

use ArchUnitPHP\Common\Extraction\ProjectAnalysis;
use ArchUnitPHP\Common\Matching\MatchTarget;
use ArchUnitPHP\Common\Matching\PatternSet;
use ArchUnitPHP\Common\Projection\NamespaceIndex;

final readonly class NamespaceInfo
{
    public const GLOBAL = NamespaceIndex::GLOBAL;

    /** @param list<string> $files */
    private function __construct(public string $name, public array $files)
    {
    }

    /**
     * @return list<self>
     * @internal
     */
    public static function collect(ProjectAnalysis $analysis): array
    {
        $namespaces = [];
        foreach ((new NamespaceIndex($analysis))->filesByLabel as $name => $files) {
            $namespaces[] = new self($name, $files);
        }

        return $namespaces;
    }

    /** @internal */
    public function matches(PatternSet $selection): bool
    {
        return $selection->matches(fn (MatchTarget $target): string|array => match ($target) {
            MatchTarget::NamespaceName => $this->name,
            default => $this->files,
        });
    }
}
