<?php

declare(strict_types=1);

namespace ArchUnitPHP\Common\Extraction;

enum SymbolKind: string
{
    case Type = 'type';
    case Function = 'function';
    case Constant = 'constant';

    public function key(string $name): string
    {
        return $this->value . ':' . ($this === self::Constant ? $name : strtolower($name));
    }
}
