<?php

declare(strict_types=1);

namespace ArchUnitPHP\Common\Extraction;

enum DeclarationKind: string
{
    case ClassType = 'class';
    case InterfaceType = 'interface';
    case TraitType = 'trait';
    case EnumType = 'enum';
    case Function = 'function';
    case Constant = 'constant';
    case ClassConstant = 'class-constant';

    public function isType(): bool
    {
        return match ($this) {
            self::ClassType, self::InterfaceType, self::TraitType, self::EnumType => true,
            default => false,
        };
    }
}
