<?php

declare(strict_types=1);

namespace ArchUnitPHP\Files;

use ArchUnitPHP\Common\Assertion\RuleMetadata;
use ArchUnitPHP\Common\Error\UserError;
use ArchUnitPHP\Common\Extraction\DependencyCompleteness;
use ArchUnitPHP\Common\Extraction\ProjectAnalysis;
use ArchUnitPHP\Common\FluentApi\Checkable;
use ArchUnitPHP\Common\FluentApi\CheckOptions;
use ArchUnitPHP\Common\FluentApi\RuleMood;
use ArchUnitPHP\Common\Matching\MatchTarget;
use ArchUnitPHP\Common\Matching\Pattern;
use ArchUnitPHP\Common\Matching\PatternSet;
use ArchUnitPHP\Common\Projection\ProjectedGraph;
use ArchUnitPHP\Files\Assertion\FileAssertions;

final readonly class FileDependencyRule implements Checkable
{
    use FileSelectors;

    /** @internal */
    public function __construct(
        private FileSelection $subjects,
        private RuleMood $mood,
        private ?PatternSet $objects = null,
    ) {
    }

    public function except(Pattern|string ...$patterns): self
    {
        return new self(
            $this->subjects,
            $this->mood,
            ($this->objects ?? PatternSet::all())->except(MatchTarget::Path, ...$patterns),
        );
    }

    public function check(?CheckOptions $options = null): array
    {
        $objects = $this->objects ?? throw new UserError('A file dependency rule requires an object selector.');
        $rule = new RuleMetadata('files.depend-on-files');
        $mood = $this->mood;
        $terminal = new FileRule(
            $this->subjects,
            $rule,
            static function (
                array $files,
                ProjectedGraph $graph,
                ProjectAnalysis $analysis,
                CheckOptions $options,
            ) use (
                $objects,
                $rule,
                $mood,
            ): array {
                $violations = FileAssertions::gatherDependencyViolations($files, $graph, $objects, $rule, $mood);
                DependencyCompleteness::requireKnown($analysis, $files, $options->strictness, $violations !== []);

                return $violations;
            },
        );

        return $terminal->check($options);
    }

    protected function refine(MatchTarget $target, Pattern|string ...$patterns): static
    {
        return new self(
            $this->subjects,
            $this->mood,
            ($this->objects ?? PatternSet::all())->with($target, ...$patterns),
        );
    }
}
