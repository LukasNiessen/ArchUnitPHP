<?php

declare(strict_types=1);

namespace ArchUnitPHP\Common\Projection;

enum TargetKind: string
{
    case InternalFile = 'internal-file';
    case ComposerPackage = 'composer-package';
    case PlatformSymbol = 'platform-symbol';
    case Unresolved = 'unresolved';
}
