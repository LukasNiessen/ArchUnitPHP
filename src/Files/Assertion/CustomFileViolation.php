<?php

declare(strict_types=1);

namespace ArchUnitPHP\Files\Assertion;

use ArchUnitPHP\Common\Assertion\RuleMetadata;
use ArchUnitPHP\Common\Assertion\Violation;
use ArchUnitPHP\Common\FluentApi\RuleMood;
use ArchUnitPHP\Common\Source\SourceLocation;
use ArchUnitPHP\Files\FileInfo;

final readonly class CustomFileViolation extends Violation
{
    public function __construct(
        RuleMetadata $rule,
        public FileInfo $file,
        public string $message,
        public RuleMood $mood,
    ) {
        parent::__construct($rule, new SourceLocation($file->path));
    }

    public function kind(): string
    {
        return 'custom-file-predicate';
    }

    protected function facts(): array
    {
        return [
            'message' => $this->message,
            'mood' => $this->mood->value,
            'name' => $this->file->name,
            'extension' => $this->file->extension,
            'directory' => $this->file->directory,
            'linesOfCode' => $this->file->linesOfCode,
        ];
    }
}
