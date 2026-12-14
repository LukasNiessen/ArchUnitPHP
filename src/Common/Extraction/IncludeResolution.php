<?php

declare(strict_types=1);

namespace ArchUnitPHP\Common\Extraction;

final readonly class IncludeResolution
{
    public function __construct(
        public IncludeReference $reference,
        public IncludeStatus $status,
        public ?string $target = null,
    ) {
    }
}
