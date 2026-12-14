<?php

declare(strict_types=1);

namespace ArchUnitPHP\Common\FluentApi;

enum ExtractionStrictness
{
    case Strict;
    case Diagnostic;
    case Permissive;
}
