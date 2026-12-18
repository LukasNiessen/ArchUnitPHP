<?php

declare(strict_types=1);

namespace ArchUnitPHP\Files;

use ArchUnitPHP\Common\Assertion\RuleMetadata;
use ArchUnitPHP\Common\FluentApi\RuleMood;
use ArchUnitPHP\Common\Matching\Matcher;
use ArchUnitPHP\Common\Matching\Pattern;
use ArchUnitPHP\Files\Assertion\FileAssertions;

final readonly class FilePredicates
{
    /** @internal */
    public function __construct(public FileSelection $subjects, public RuleMood $mood)
    {
    }

    public function haveName(Pattern|string ...$patterns): FileRule
    {
        return $this->property('files.have-name', Matcher::fileName(...$patterns));
    }

    public function beInFolder(Pattern|string ...$patterns): FileRule
    {
        return $this->property('files.be-in-folder', Matcher::folder(...$patterns));
    }

    public function beInPath(Pattern|string ...$patterns): FileRule
    {
        return $this->property('files.be-in-path', Matcher::path(...$patterns));
    }

    public function dependOnFiles(): FileDependencyRule
    {
        return new FileDependencyRule($this->subjects, $this->mood);
    }

    private function property(string $id, Matcher $matcher): FileRule
    {
        $rule = new RuleMetadata($id);
        $mood = $this->mood;

        return new FileRule(
            $this->subjects,
            $rule,
            static fn (array $files): array => FileAssertions::gatherPropertyViolations($files, $rule, $matcher, $mood),
        );
    }
}
