<?php

declare(strict_types=1);

namespace ArchUnitPHP\Common\FluentApi;

use ArchUnitPHP\Common\Assertion\Violation;
use ArchUnitPHP\Common\Error\TechnicalError;
use ArchUnitPHP\Common\Error\UserError;

interface Checkable
{
    /**
     * @return list<Violation> An empty list means the rule passed.
     * @throws UserError For invalid rule input.
     * @throws TechnicalError When analysis cannot produce a trustworthy result.
     */
    public function check(?CheckOptions $options = null): array;
}
