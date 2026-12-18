<?php

declare(strict_types=1);

namespace ArchUnitPHP\Layers;

use ArchUnitPHP\Common\FluentApi\RuleMood;

final readonly class LayerPolicyStage
{
    /** @internal */
    public function __construct(private LayerArchitecture $architecture, private string $subject)
    {
    }

    public function mayOnlyDependOnLayers(string ...$targets): LayerArchitecture
    {
        return $this->architecture->withPolicy(new LayerPolicy(
            $this->subject,
            RuleMood::Should,
            array_values($targets),
        ));
    }

    public function mayNotDependOnLayers(string ...$targets): LayerArchitecture
    {
        return $this->architecture->withPolicy(new LayerPolicy(
            $this->subject,
            RuleMood::ShouldNot,
            array_values($targets),
        ));
    }
}
