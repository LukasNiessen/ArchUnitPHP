<?php

declare(strict_types=1);

namespace ArchUnitPHP\Common\Extraction;

use ArchUnitPHP\Common\Projection\TargetKind;

/** @internal */
final readonly class TargetClassifier
{
    public function __construct(private PlatformSymbols $platform, private InstalledPackages $packages)
    {
    }

    public function symbol(SymbolResolution $resolution): DependencyTarget
    {
        $reference = $resolution->reference;
        $unknown = new DependencyTarget(TargetKind::Unresolved, $reference->name, $reference->name);
        if (
            $resolution->status === ResolutionStatus::Ambiguous
            || $resolution->status === ResolutionStatus::CaseMismatch
        ) {
            return $unknown;
        }

        $declaration = $resolution->target();
        if (
            $declaration !== null
            && $reference->kind->key($reference->name) === $reference->kind->key($declaration->name)
        ) {
            return new DependencyTarget(TargetKind::InternalFile, $declaration->location->path, $declaration->name);
        }

        $external = $this->external($reference->kind, $reference->name);
        if ($external !== null) {
            return $external;
        }

        if ($declaration !== null) {
            return new DependencyTarget(TargetKind::InternalFile, $declaration->location->path, $declaration->name);
        }

        return $reference->fallbackName === null ? $unknown : (
            $this->external($reference->kind, $reference->fallbackName) ?? $unknown
        );
    }

    public function include(IncludeResolution $resolution): DependencyTarget
    {
        if ($resolution->target === null) {
            return new DependencyTarget(TargetKind::Unresolved, $resolution->status->value);
        }

        if ($resolution->status === IncludeStatus::Resolved) {
            return new DependencyTarget(TargetKind::InternalFile, $resolution->target);
        }

        if ($resolution->status === IncludeStatus::Resource) {
            return new DependencyTarget(TargetKind::Resource, $resolution->target);
        }

        if ($resolution->status === IncludeStatus::NotAnalyzed) {
            $owners = $this->packages->fileOwners($resolution->target);
            if (count($owners) === 1) {
                return new DependencyTarget(TargetKind::ComposerPackage, $owners[0], $resolution->target);
            }
        }

        return new DependencyTarget(TargetKind::Unresolved, $resolution->target);
    }

    private function external(SymbolKind $kind, string $name): ?DependencyTarget
    {
        $platform = $this->platform->find($kind, $name);
        if ($platform !== null) {
            return $platform;
        }

        $owners = $this->packages->owners($kind, $name);

        return match (count($owners)) {
            0 => null,
            1 => new DependencyTarget(TargetKind::ComposerPackage, $owners[0], $name),
            default => new DependencyTarget(TargetKind::Unresolved, $name, $name),
        };
    }
}
