<?php

declare(strict_types=1);

namespace ArchUnitPHP\Files;

use ArchUnitPHP\Common\Matching\MatchTarget;
use ArchUnitPHP\Common\Source\ProjectRelativePath;

final readonly class FileInfo
{
    public string $path;
    public string $name;
    public string $extension;
    public string $directory;
    public int $linesOfCode;

    public function __construct(string $path, public string $content)
    {
        $this->path = (new ProjectRelativePath($path))->value;
        $basename = MatchTarget::FileName->subject($this->path);
        $dot = strrpos($basename, '.');
        $this->name = $dot === false ? $basename : substr($basename, 0, $dot);
        $this->extension = $dot === false ? '' : substr($basename, $dot);
        $this->directory = MatchTarget::Folder->subject($this->path);

        $lines = preg_split('/\r\n|\n|\r/', $content) ?: [];
        $this->linesOfCode = count(array_filter($lines, static fn (string $line): bool => trim($line) !== ''));
    }
}
