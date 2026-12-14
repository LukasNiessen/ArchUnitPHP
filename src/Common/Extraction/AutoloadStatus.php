<?php

declare(strict_types=1);

namespace ArchUnitPHP\Common\Extraction;

enum AutoloadStatus: string
{
    case Found = 'found';
    case Unconfigured = 'unconfigured';
    case Missing = 'missing';
    case Ambiguous = 'ambiguous';
    case CaseMismatch = 'case-mismatch';
}
