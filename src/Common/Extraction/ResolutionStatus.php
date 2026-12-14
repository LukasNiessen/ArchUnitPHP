<?php

declare(strict_types=1);

namespace ArchUnitPHP\Common\Extraction;

enum ResolutionStatus: string
{
    case Resolved = 'resolved';
    case Unresolved = 'unresolved';
    case Ambiguous = 'ambiguous';
    case CaseMismatch = 'case-mismatch';
}
