<?php

declare(strict_types=1);

namespace ArchUnitPHP\Common\Logging;

interface CheckLogger
{
    /** @param array<string, bool|int|string|null> $context */
    public function log(string $event, array $context = []): void;
}
