<?php

declare(strict_types=1);

namespace ArchUnitPHP\Common\Extraction;

use ArchUnitPHP\Common\Projection\ImportKind;
use ArchUnitPHP\Common\Source\SourceLocation;

final readonly class IncludeReference
{
    public function __construct(
        public ImportKind $kind,
        public SourceLocation $location,
        public ?IncludePath $path,
        public ?string $sourceType = null,
        public string $sourceNamespace = '',
    ) {
    }
}
