<?php

declare(strict_types=1);

namespace ArchUnitPHP\Files;

use ArchUnitPHP\Common\Error\UserError;
use Throwable;

final class FilePredicateError extends UserError
{
    public function __construct(string $message, public readonly string $sourcePath, ?Throwable $previous = null)
    {
        parent::__construct($message, previous: $previous);
    }
}
