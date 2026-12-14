<?php

declare(strict_types=1);

namespace ArchUnitPHP\Common\Extraction;

enum SymbolKind: string
{
    case Type = 'type';
    case Function = 'function';
    case Constant = 'constant';
}
