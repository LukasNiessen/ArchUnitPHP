<?php

declare(strict_types=1);

namespace ArchUnitPHP\Graph;

enum SnapshotProjection: string
{
    case Files = 'files';
    case Folders = 'folders';
    case Namespaces = 'namespaces';
    case Packages = 'packages';
}
