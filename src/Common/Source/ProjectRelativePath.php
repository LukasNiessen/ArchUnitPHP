<?php

declare(strict_types=1);

namespace ArchUnitPHP\Common\Source;

use InvalidArgumentException;

/**
 * A lexical file identity within a project. No filesystem access is performed.
 *
 * @internal
 */
final readonly class ProjectRelativePath
{
    public string $value;

    public function __construct(string $path)
    {
        $normalized = str_replace('\\', '/', $path);

        if (
            preg_match('//u', $normalized) !== 1
            || str_contains($normalized, "\0")
            || preg_match('/^[A-Za-z]:/', $normalized) === 1
            || array_intersect(['', '.', '..'], explode('/', $normalized)) !== []
        ) {
            throw new InvalidArgumentException('Expected a project-relative UTF-8 file path with canonical segments.');
        }

        $this->value = $normalized;
    }
}
