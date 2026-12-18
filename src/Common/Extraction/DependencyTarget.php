<?php

declare(strict_types=1);

namespace ArchUnitPHP\Common\Extraction;

use ArchUnitPHP\Common\Error\DiagnosticCode;
use ArchUnitPHP\Common\Projection\TargetKind;

final readonly class DependencyTarget
{
    public function __construct(
        public TargetKind $kind,
        public string $identity,
        public ?string $symbol = null,
        public ?DiagnosticCode $diagnostic = null,
    ) {
    }
}
