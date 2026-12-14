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
}
