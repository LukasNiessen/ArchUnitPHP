<?php

declare(strict_types=1);

namespace ArchUnitPHP\Files\Assertion;

use ArchUnitPHP\Common\Assertion\CycleViolation;
use ArchUnitPHP\Common\Assertion\MissingCycleViolation;
use ArchUnitPHP\Common\Assertion\RuleMetadata;
use ArchUnitPHP\Common\FluentApi\RuleMood;
use ArchUnitPHP\Common\Matching\Matcher;
use ArchUnitPHP\Common\Matching\PatternSet;
use ArchUnitPHP\Common\Projection\CycleOptions;
use ArchUnitPHP\Common\Projection\CycleWitness;
use ArchUnitPHP\Common\Projection\Graph;
use ArchUnitPHP\Common\Projection\GraphCycles;
use ArchUnitPHP\Common\Projection\ProjectedGraph;
use ArchUnitPHP\Files\FileInfo;
use ArchUnitPHP\Files\FilePredicateError;
use Throwable;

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

    /**
     * @param list<string> $files
     * @return list<CycleViolation|MissingCycleViolation>
     */
    public static function gatherCycleViolations(
        array $files,
        ProjectedGraph $graph,
        RuleMetadata $rule,
        RuleMood $mood,
        CycleOptions $options,
    ): array {
        $cycles = GraphCycles::enumerate($graph, $options);
        if ($mood->accepts($cycles->cycles === [])) {
            return [];
        }
        if ($cycles->cycles === []) {
            return [new MissingCycleViolation($rule, $files)];
        }

        return array_map(
            static fn (CycleWitness $witness): CycleViolation => new CycleViolation(
                $rule,
                $witness,
                $cycles->truncated,
            ),
            GraphCycles::witnesses($graph, $cycles),
        );
    }

    /**
     * @param list<string> $files
     * @return list<ExternalDependencyViolation>
     */
    public static function gatherExternalDependencyViolations(
        array $files,
        Graph $graph,
        PatternSet $objects,
        RuleMetadata $rule,
        RuleMood $mood,
    ): array {
        $subjects = array_fill_keys($files, true);
        $violations = [];
        foreach ($graph->edges as $edge) {
            if (
                $edge->isExternal() && isset($subjects[$edge->source])
                && !$mood->accepts($objects->matches(static fn (): string => $edge->target))
            ) {
                $violations[] = new ExternalDependencyViolation($rule, $edge, $mood);
            }
        }

        return $violations;
    }

    /**
     * @param list<FileInfo> $files
     * @param callable(FileInfo): mixed $condition Must return bool.
     * @return list<CustomFileViolation>
     */
    public static function gatherCustomViolations(
        array $files,
        callable $condition,
        string $message,
        RuleMetadata $rule,
        RuleMood $mood,
    ): array {
        $violations = [];
        foreach ($files as $file) {
            try {
                $result = $condition($file);
            } catch (Throwable $error) {
                throw new FilePredicateError('The custom file predicate threw an exception.', $file->path, $error);
            }
            if (!is_bool($result)) {
                throw new FilePredicateError('The custom file predicate must return a boolean.', $file->path);
            }
            if (!$mood->accepts($result)) {
                $violations[] = new CustomFileViolation($rule, $file, $message, $mood);
            }
        }

        return $violations;
    }
}
