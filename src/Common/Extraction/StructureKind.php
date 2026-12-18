<?php

declare(strict_types=1);

namespace ArchUnitPHP\Common\Extraction;

/** @internal Syntactic declarations and member occurrences. */
enum StructureKind: string
{
    case ClassType = 'class';
    case InterfaceType = 'interface';
    case TraitType = 'trait';
    case EnumType = 'enum';
    case AnonymousClass = 'anonymous-class';
    case Function = 'function';
    case Closure = 'closure';
    case Method = 'method';
    case Property = 'property';
    case PropertyHook = 'property-hook';

    public function isNamedType(): bool
    {
        return match ($this) {
            self::ClassType, self::InterfaceType, self::TraitType, self::EnumType => true,
            default => false,
        };
    }
}
