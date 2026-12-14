<?php

declare(strict_types=1);

namespace ArchUnitPHP\Common\Extraction;

use ArchUnitPHP\Common\Projection\TargetKind;
use ReflectionExtension;

/** @internal */
final readonly class PlatformSymbols
{
    /** @param array<string, string> $extensionsBySymbol */
    private function __construct(private array $extensionsBySymbol)
    {
    }

    public static function fromRuntime(): self
    {
        $symbols = [];
        foreach (get_loaded_extensions() as $name) {
            $extension = new ReflectionExtension($name);
            $byKind = [
                [SymbolKind::Type, array_keys($extension->getClasses())],
                [SymbolKind::Function, array_keys($extension->getFunctions())],
                [SymbolKind::Constant, array_keys($extension->getConstants())],
            ];
            foreach ($byKind as [$kind, $names]) {
                foreach ($names as $symbol) {
                    $symbols[$kind->key($symbol)] = strtolower($name);
                }
            }
        }

        return new self($symbols);
    }

    public function find(SymbolKind $kind, string $name): ?DependencyTarget
    {
        $extension = $this->extensionsBySymbol[$kind->key($name)] ?? null;
        if ($extension === null) {
            return null;
        }

        if ($extension === 'core' || $extension === 'standard') {
            return new DependencyTarget(TargetKind::PlatformSymbol, 'php', $name);
        }

        return new DependencyTarget(TargetKind::ExtensionSymbol, 'ext-' . str_replace(' ', '-', $extension), $name);
    }
}
