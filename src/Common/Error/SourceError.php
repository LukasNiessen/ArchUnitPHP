<?php

declare(strict_types=1);

namespace ArchUnitPHP\Common\Error;

use ArchUnitPHP\Common\Source\ProjectRelativePath;
use Throwable;

final class SourceError extends TechnicalError
{
    public readonly ?string $sourcePath;

    /**
     * The message comes from the library and can be shown to the user. The previous
     * exception is available to the caller for debugging and can contain private paths.
     */
    public function __construct(
        string $message,
        ?string $sourcePath = null,
        ?Throwable $previous = null,
        public readonly ?int $sourceLine = null,
    ) {
        $this->sourcePath = $sourcePath === null ? null : (new ProjectRelativePath($sourcePath))->value;

        parent::__construct($message, previous: $previous);
    }
}
