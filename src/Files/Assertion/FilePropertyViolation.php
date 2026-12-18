<?php

declare(strict_types=1);

namespace ArchUnitPHP\Files\Assertion;

use ArchUnitPHP\Common\Assertion\RuleMetadata;
use ArchUnitPHP\Common\Assertion\Violation;
use ArchUnitPHP\Common\FluentApi\RuleMood;
use ArchUnitPHP\Common\Matching\Matcher;
use ArchUnitPHP\Common\Source\SourceLocation;

final readonly class FilePropertyViolation extends Violation
{
    /** @var list<array{syntax: string, value: string}> */
    public array $patterns;
    public string $target;

    public function __construct(RuleMetadata $rule, string $file, Matcher $matcher, public RuleMood $mood)
    {
        parent::__construct($rule, new SourceLocation($file));
        $this->target = $matcher->target->name;
        $this->patterns = $matcher->patterns();
    }

    public function kind(): string
    {
        return 'file-property';
    }

    protected function facts(): array
    {
        return ['target' => $this->target, 'mood' => $this->mood->value, 'patterns' => $this->patterns];
    }
}
