<?php

declare(strict_types=1);

namespace ArchUnitPHP\Common\Projection;

use ArchUnitPHP\Common\Source\ProjectRelativePath;
use InvalidArgumentException;

final readonly class Edge
{
    public string $source;
    public string $target;

    /** @var list<DependencyEvidence> */
    public array $evidence;

    /** @var list<ImportKind> */
    public array $importKinds;

    /** @param list<DependencyEvidence> $evidence */
    public function __construct(string $source, string $target, public TargetKind $targetKind, array $evidence)
    {
        $this->source = (new ProjectRelativePath($source))->value;
        if ($target === '' || str_contains($target, "\0") || preg_match('//u', $target) !== 1) {
            throw new InvalidArgumentException('A dependency target must have a non-empty UTF-8 identifier.');
        }

        $this->target = $targetKind === TargetKind::InternalFile ? (new ProjectRelativePath($target))->value : $target;

        if ($evidence === []) {
            throw new InvalidArgumentException('A dependency edge must have evidence.');
        }

        usort(
            $evidence,
            static fn (DependencyEvidence $first, DependencyEvidence $second): int => $first->compare($second),
        );
        $unique = [];
        $kinds = [];
        $previous = null;
        foreach ($evidence as $item) {
            if ($previous === null || $previous->compare($item) !== 0) {
                $unique[] = $item;
                $kinds[$item->kind->value] = $item->kind;
                $previous = $item;
            }
        }

        $this->evidence = $unique;
        $this->importKinds = array_values($kinds);
    }

    public function isSelfEdge(): bool
    {
        return $this->targetKind === TargetKind::InternalFile && $this->source === $this->target;
    }

    public function isExternal(): bool
    {
        return match ($this->targetKind) {
            TargetKind::ComposerPackage, TargetKind::PlatformSymbol, TargetKind::ExtensionSymbol => true,
            default => false,
        };
    }

    public function identity(): string
    {
        return $this->source . "\0" . $this->target . "\0" . $this->targetKind->value;
    }

    /**
     * @return list<array{
     *     source: string, target: string, kind: string, line: ?int, symbol: ?string,
     *     sourceType: ?string, targetType: ?string, sourceNamespace: ?string, targetNamespace: ?string,
     *     sourcePackage: ?string, targetPackage: ?string,
     * }>
     */
    public function evidenceFacts(): array
    {
        return array_map(fn (DependencyEvidence $item): array => [
            'source' => $this->source,
            'target' => $this->target,
            'kind' => $item->kind->value,
            'line' => $item->line,
            'symbol' => $item->symbol,
            'sourceType' => $item->sourceType,
            'targetType' => $item->targetType,
            'sourceNamespace' => $item->sourceNamespace,
            'targetNamespace' => $item->targetNamespace,
            'sourcePackage' => $item->sourcePackage,
            'targetPackage' => $item->targetPackage,
        ], $this->evidence);
    }

    public function firstEvidenceLine(): ?int
    {
        $first = null;
        foreach ($this->evidence as $item) {
            if ($item->line !== null && ($first === null || $item->line < $first)) {
                $first = $item->line;
            }
        }

        return $first;
    }

    public function equals(self $other): bool
    {
        if ($this->identity() !== $other->identity() || count($this->evidence) !== count($other->evidence)) {
            return false;
        }

        foreach ($this->evidence as $index => $item) {
            if ($item->compare($other->evidence[$index]) !== 0) {
                return false;
            }
        }

        return true;
    }
}
