<?php

declare(strict_types=1);

namespace ArchUnitPHP\Files;

use ArchUnitPHP\Common\FluentApi\RuleMood;

final readonly class FilePredicates
{
    /** @internal */
    public function __construct(public FileSelection $subjects, public RuleMood $mood)
    {
    }
}
