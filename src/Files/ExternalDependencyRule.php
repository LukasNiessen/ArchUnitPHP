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

final readonly class ExternalDependencyRule implements Checkable
{
    /** @internal */
    public function __construct(
        private FileSelection $subjects,
        private RuleMood $mood,
        private ?PatternSet $objects = null,
        private ?string $rationale = null,
    ) {
    }

    public function matching(Pattern|string ...$patterns): self
    {
        return new self(
            $this->subjects,
            $this->mood,
            ($this->objects ?? PatternSet::all())->with(MatchTarget::Path, ...$patterns),
            $this->rationale,
        );
    }

    public function except(Pattern|string ...$patterns): self
    {
        return new self(
            $this->subjects,
            $this->mood,
            ($this->objects ?? PatternSet::all())->except(MatchTarget::Path, ...$patterns),
            $this->rationale,
        );
    }

    public function because(string $rationale): self
    {
        RuleMetadata::validateRationale($rationale);

        return new self($this->subjects, $this->mood, $this->objects, $rationale);
    }

    public function check(?CheckOptions $options = null): array
    {
        $objects = $this->objects ?? throw new UserError('An external dependency rule requires a module selector.');
        $rule = new RuleMetadata('files.depend-on-external-modules', $this->rationale);
        $mood = $this->mood;
        $terminal = new FileRule(
            $this->subjects,
            $rule,
            static function (
                RuleMetadata $rule,
                array $files,
                ProjectedGraph $graph,
                ProjectAnalysis $analysis,
                CheckOptions $options,
            ) use (
                $objects,
                $mood,
            ): array {
                $violations = FileAssertions::gatherExternalDependencyViolations(
                    $files,
                    $analysis->graph,
                    $objects,
                    $rule,
                    $mood,
                );
                DependencyCompleteness::requireKnown($analysis, $files, $options->strictness, $violations !== []);

                return $violations;
            },
        );

        return $terminal->check($options);
    }
}
