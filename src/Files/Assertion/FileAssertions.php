<?php

declare(strict_types=1);

namespace ArchUnitPHP\Files\Assertion;

use ArchUnitPHP\Common\Assertion\RuleMetadata;
use ArchUnitPHP\Common\FluentApi\RuleMood;
use ArchUnitPHP\Common\Matching\Matcher;
use ArchUnitPHP\Common\Matching\PatternSet;
use ArchUnitPHP\Common\Projection\ProjectedGraph;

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

    /**
     * @param list<string> $files
     * @return list<FileDependencyViolation>
     */
    public static function gatherDependencyViolations(
        array $files,
        ProjectedGraph $graph,
        PatternSet $objects,
        RuleMetadata $rule,
        RuleMood $mood,
    ): array {
        $subjects = array_fill_keys($files, true);
        $violations = [];
        foreach ($graph->edges as $dependency) {
            if (
                isset($subjects[$dependency->sourceLabel])
                && !$mood->accepts($objects->matches(static fn (): string => $dependency->targetLabel))
            ) {
                $violations[] = new FileDependencyViolation($rule, $dependency, $mood);
            }
        }

        return $violations;
    }
}
