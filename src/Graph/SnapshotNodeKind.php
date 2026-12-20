<?php

declare(strict_types=1);

namespace ArchUnitPHP\Graph;

enum SnapshotNodeKind: string
{
    case File = 'internal-file';
    case Folder = 'folder';
    case NamespaceNode = 'namespace';
    case InternalPackage = 'internal-package';
    case ComposerPackage = 'composer-package';
    case PlatformSymbol = 'platform-symbol';
    case ExtensionSymbol = 'extension-symbol';
    case Resource = 'resource';
    case Unresolved = 'unresolved';
}
