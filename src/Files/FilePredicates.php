<?php

declare(strict_types=1);

namespace ArchUnitPHP\Files;

use ArchUnitPHP\Common\Assertion\RuleMetadata;
use ArchUnitPHP\Common\Error\UserError;
use ArchUnitPHP\Common\Extraction\DependencyCompleteness;
use ArchUnitPHP\Common\Extraction\ProjectAnalysis;
use ArchUnitPHP\Common\FluentApi\CheckOptions;
use ArchUnitPHP\Common\FluentApi\RuleMood;
use ArchUnitPHP\Common\Matching\Matcher;
use ArchUnitPHP\Common\Matching\Pattern;
use ArchUnitPHP\Common\Projection\CycleOptions;
use ArchUnitPHP\Common\Projection\GraphMappers;
use ArchUnitPHP\Common\Projection\GraphProjector;
use ArchUnitPHP\Common\Projection\ProjectedGraph;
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

    public function dependOnExternalModules(): ExternalDependencyRule
    {
        return new ExternalDependencyRule($this->subjects, $this->mood);
    }

    public function haveNoCycles(?CycleOptions $cycleOptions = null): FileRule
    {
        $cycleOptions ??= new CycleOptions();
        $rule = new RuleMetadata('files.have-no-cycles');
        $mood = $this->mood;

        return new FileRule(
            $this->subjects,
            $rule,
            static function (
                RuleMetadata $rule,
                array $files,
                ProjectedGraph $graph,
                ProjectAnalysis $analysis,
                CheckOptions $options,
            ) use (
                $mood,
                $cycleOptions,
            ): array {
                if ($cycleOptions->includeSelfLoops) {
                    $graph = GraphProjector::project($analysis->graph, GraphMappers::perInternalEdge(), true);
                }
                $induced = GraphProjector::induced($graph, $files);
                $violations = FileAssertions::gatherCycleViolations($files, $induced, $rule, $mood, $cycleOptions);
                $provenFailure = $mood === RuleMood::Should && $violations !== [];
                DependencyCompleteness::requireKnown($analysis, $files, $options->strictness, $provenFailure);

                return $violations;
            },
        );
    }

    /** @param callable(FileInfo): mixed $condition Must return a boolean. */
    public function adhereTo(callable $condition, string $message): FileRule
    {
        if (trim($message) === '' || preg_match('//u', $message) !== 1 || str_contains($message, "\0")) {
            throw new UserError('A custom predicate requires a non-empty UTF-8 message.');
        }

        $rule = new RuleMetadata('files.adhere-to');
        $mood = $this->mood;

        return new FileRule(
            $this->subjects,
            $rule,
            static function (
                RuleMetadata $rule,
                array $files,
                ProjectedGraph $graph,
                ProjectAnalysis $analysis,
            ) use (
                $condition,
                $message,
                $mood,
            ): array {
                $infos = array_map(
                    static fn (string $path): FileInfo => new FileInfo($path, $analysis->sourceContents[$path]),
                    $files,
                );

                return FileAssertions::gatherCustomViolations($infos, $condition, $message, $rule, $mood);
            },
        );
    }

    private function property(string $id, Matcher $matcher): FileRule
    {
        $rule = new RuleMetadata($id);
        $mood = $this->mood;

        return new FileRule(
            $this->subjects,
            $rule,
            static fn (RuleMetadata $rule, array $files): array =>
                FileAssertions::gatherPropertyViolations($files, $rule, $matcher, $mood),
        );
    }
}
