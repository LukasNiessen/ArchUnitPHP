<?php

declare(strict_types=1);

namespace ArchUnitPHP\Common\Extraction;

use ArchUnitPHP\Common\Error\DiagnosticCode;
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
        $code = match ($resolution->status) {
            ResolutionStatus::Ambiguous => DiagnosticCode::AmbiguousSymbol,
            ResolutionStatus::CaseMismatch => DiagnosticCode::CaseMismatch,
            default => DiagnosticCode::UnresolvedSymbol,
        };
        $unknown = new DependencyTarget(TargetKind::Unresolved, $reference->name, $reference->name, $code);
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

        $external = $this->external($reference->kind, $reference->name, $reference->location->path);
        if ($external !== null) {
            return $external;
        }

        if ($declaration !== null) {
            return new DependencyTarget(TargetKind::InternalFile, $declaration->location->path, $declaration->name);
        }

        return $reference->fallbackName === null ? $unknown : (
            $this->external($reference->kind, $reference->fallbackName, $reference->location->path) ?? $unknown
        );
    }

    public function include(IncludeResolution $resolution): DependencyTarget
    {
        $code = match ($resolution->status) {
            IncludeStatus::Dynamic => DiagnosticCode::DynamicInclude,
            IncludeStatus::ContextDependent => DiagnosticCode::IncludeContext,
            IncludeStatus::Missing => DiagnosticCode::MissingInclude,
            IncludeStatus::OutsideProject => DiagnosticCode::IncludeOutsideProject,
            IncludeStatus::NotAnalyzed => DiagnosticCode::IncludeNotAnalyzed,
            IncludeStatus::InvalidPath => DiagnosticCode::InvalidIncludePath,
            default => null,
        };
        if ($resolution->target === null) {
            return new DependencyTarget(TargetKind::Unresolved, $resolution->status->value, diagnostic: $code);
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

        return new DependencyTarget(TargetKind::Unresolved, $resolution->target, diagnostic: $code);
    }

    private function external(SymbolKind $kind, string $name, string $sourceFile): ?DependencyTarget
    {
        $platform = $this->platform->find($kind, $name);
        if ($platform !== null) {
            return $platform;
        }

        $owners = $this->packages->owners($kind, $name, $sourceFile);

        return match (count($owners)) {
            0 => null,
            1 => new DependencyTarget(TargetKind::ComposerPackage, $owners[0], $name),
            default => new DependencyTarget(TargetKind::Unresolved, $name, $name, DiagnosticCode::AmbiguousSymbol),
        };
    }
}
