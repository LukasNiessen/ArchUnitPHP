<?php

declare(strict_types=1);

namespace ArchUnitPHP\Layers;

use ArchUnitPHP\Common\Assertion\RuleMetadata;
use ArchUnitPHP\Common\Assertion\Violation;

final readonly class EmptyLayerViolation extends Violation
{
    public function __construct(public string $layer)
    {
        parent::__construct(new RuleMetadata('layers.empty-layer'));
    }

    public function kind(): string
    {
        return 'empty-layer';
    }

    protected function facts(): array
    {
        return ['layer' => $this->layer];
    }
}
