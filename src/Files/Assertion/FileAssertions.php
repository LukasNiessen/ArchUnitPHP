<?php

declare(strict_types=1);

namespace ArchUnitPHP\Files\Assertion;

use ArchUnitPHP\Common\Assertion\RuleMetadata;
use ArchUnitPHP\Common\FluentApi\RuleMood;
use ArchUnitPHP\Common\Matching\Matcher;

final class FileAssertions
{
    /**
     * @param list<string> $files
     * @return list<FilePropertyViolation>
     */
    public static function gatherPropertyViolations(
        array $files,
        RuleMetadata $rule,
        Matcher $matcher,
        RuleMood $mood,
    ): array {
        $violations = [];
        foreach ($files as $file) {
            if (!$mood->accepts($matcher->matches($file))) {
                $violations[] = new FilePropertyViolation($rule, $file, $matcher, $mood);
            }
        }

        return $violations;
    }
}
