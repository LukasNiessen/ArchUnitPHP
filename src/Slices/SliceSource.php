<?php

declare(strict_types=1);

namespace ArchUnitPHP\Slices;

enum SliceSource
{
    case FilePath;
    case NamespaceName;
}
