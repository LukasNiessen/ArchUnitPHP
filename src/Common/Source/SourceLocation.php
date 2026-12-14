<?php

declare(strict_types=1);

namespace ArchUnitPHP\Common\Source;

use ArchUnitPHP\Common\Error\UserError;
use JsonSerializable;

final readonly class SourceLocation implements JsonSerializable
{
    public string $path;

    public function __construct(string $path, public ?int $line = null, public ?int $column = null)
    {
        $this->path = (new ProjectRelativePath($path))->value;

        if (($line !== null && $line < 1) || ($column !== null && ($column < 1 || $line === null))) {
            throw new UserError('Source locations use positive one-based line and column numbers.');
        }
    }

    /** @return array{path: string, line: ?int, column: ?int} */
    public function jsonSerialize(): array
    {
        return ['path' => $this->path, 'line' => $this->line, 'column' => $this->column];
    }
}
