<?php

declare(strict_types=1);

namespace ArchUnitPHP\Types;

enum TypeKind: string
{
    case ClassType = 'class';
    case InterfaceType = 'interface';
    case TraitType = 'trait';
    case EnumType = 'enum';
}
