<?php

declare(strict_types=1);

namespace ArchUnitPHP\Common\Extraction;

use ArchUnitPHP\Common\Projection\ImportKind;
use ArchUnitPHP\Common\Source\SourceLocation;

final readonly class SuppressedReference
{
    public function __construct(
        public ImportKind $kind,
        public string $target,
        public SourceLocation $location,
    ) {
    }
}
