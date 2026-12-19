<?php

declare(strict_types=1);

namespace Acceptance\Domain;

interface Port
{
    public function save(): void;
}
