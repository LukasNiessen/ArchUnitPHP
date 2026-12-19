<?php

declare(strict_types=1);

namespace ArchUnitPHP\Common\Projection;

interface NodeGrouping
{
    public function sourceKind(): GroupingSource;

    public function label(string $value): ?string;
}
