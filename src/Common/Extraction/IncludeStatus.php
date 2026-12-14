<?php

declare(strict_types=1);

namespace ArchUnitPHP\Common\Extraction;

enum IncludeStatus: string
{
    case Resolved = 'resolved';
    case Dynamic = 'dynamic';
    case ContextDependent = 'context-dependent';
    case Missing = 'missing';
    case OutsideProject = 'outside-project';
    case NotAnalyzed = 'not-analyzed';
    case Resource = 'resource';
    case InvalidPath = 'invalid-path';
}
