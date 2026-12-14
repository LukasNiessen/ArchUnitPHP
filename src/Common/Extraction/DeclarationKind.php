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
        return $this->symbolKind() === SymbolKind::Type;
    }

    public function symbolKind(): ?SymbolKind
    {
        return match ($this) {
            self::ClassType, self::InterfaceType, self::TraitType, self::EnumType => SymbolKind::Type,
            self::Function => SymbolKind::Function,
            self::Constant => SymbolKind::Constant,
            self::ClassConstant => null,
        };
    }
}
