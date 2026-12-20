<?php

declare(strict_types=1);

namespace ArchUnitPHP\Testing;

use ArchUnitPHP\Common\Assertion\EmptyTestViolation;
use ArchUnitPHP\Common\Assertion\CycleViolation;
use ArchUnitPHP\Common\Assertion\MissingCycleViolation;
use ArchUnitPHP\Common\Assertion\ProjectedDependencyViolation;
use ArchUnitPHP\Common\Assertion\Violation;
use ArchUnitPHP\Common\Error\TechnicalError;
use ArchUnitPHP\Common\Error\UserError;
use ArchUnitPHP\Common\FluentApi\RuleMood;
use ArchUnitPHP\Common\Projection\Edge;
use ArchUnitPHP\Files\Assertion\ExternalDependencyViolation;
use ArchUnitPHP\Files\Assertion\CustomFileViolation;
use ArchUnitPHP\Files\Assertion\FileDependencyViolation;
use ArchUnitPHP\Files\Assertion\FilePropertyViolation;
use ArchUnitPHP\Layers\EmptyLayerViolation;
use ArchUnitPHP\Metrics\MetricComparison;
use ArchUnitPHP\Metrics\MetricViolation;
use ArchUnitPHP\Slices\DiagramDifference;
use ArchUnitPHP\Slices\DiagramViolation;

final class ViolationFormatter
{
    /** @param list<Violation> $violations */
    public static function format(array $violations, bool $color = false, ?int $width = null): string
    {
        if ($width !== null && $width < 1) {
            throw new UserError('Report width must be positive.');
        }

        if ($violations === []) {
            return 'Architecture check passed.';
        }

        usort($violations, static fn (Violation $left, Violation $right): int => $left->compare($right));
        $count = count($violations);
        $lines = [$count . ' architecture ' . ($count === 1 ? 'violation.' : 'violations.')];
        $previousRule = null;
        foreach ($violations as $index => $violation) {
            $metadata = $violation->rule->jsonSerialize();
            if ($metadata !== $previousRule) {
                $heading = $violation->rule->id;
                $lines[] = $color ? "\033[1m$heading\033[0m" : $heading;
                if ($violation->rule->rationale !== null) {
                    $reason = self::safe($violation->rule->rationale);
                    $lines[] = $width === null ? '  Because ' . $reason : self::wrap($reason, '  Because ', $width);
                }
                $previousRule = $metadata;
            }

            $prefix = '  ' . ($index + 1) . '. ';
            $description = self::describe($violation);
            $lines[] = $width === null ? $prefix . $description : self::wrap($description, $prefix, $width);
        }

        return implode("\n", $lines);
    }

    private static function describe(Violation $violation): string
    {
        $location = $violation->location;
        $prefix = '';
        if ($location !== null) {
            $prefix = self::safe($location->path);
            if ($location->line !== null) {
                $prefix .= ':' . $location->line;
                if ($location->column !== null) {
                    $prefix .= ':' . $location->column;
                }
            }
            $prefix .= ' ';
        }

        return $prefix . match (true) {
            $violation instanceof EmptyTestViolation => 'No subjects matched the rule selectors.',
            $violation instanceof EmptyLayerViolation => 'No subjects matched layer '
                . self::safe($violation->layer) . '.',
            $violation instanceof DiagramViolation => self::diagram($violation),
            $violation instanceof MetricViolation => self::metric($violation),
            $violation instanceof FileDependencyViolation => self::dependency($violation),
            $violation instanceof ExternalDependencyViolation => self::dependencyText(
                'external module ' . self::safe($violation->dependency->target),
                $violation->mood,
                [$violation->dependency],
            ),
            $violation instanceof ProjectedDependencyViolation => self::safe($violation->dependency->sourceLabel)
                . ' ' . self::dependencyText(
                    self::safe($violation->dependency->targetLabel),
                    $violation->mood,
                    $violation->dependency->cumulatedEdges,
                ),
            $violation instanceof FilePropertyViolation => self::property($violation),
            $violation instanceof CustomFileViolation => self::safe($violation->message)
                . ($violation->mood === RuleMood::ShouldNot ? ' (forbidden predicate matched)' : ''),
            $violation instanceof CycleViolation => 'dependency cycle ' . implode(' -> ', array_map(
                self::safe(...),
                $violation->cycle->path,
            )) . ($violation->truncated ? ' (additional cycles omitted).' : '.'),
            $violation instanceof MissingCycleViolation => 'Expected a cycle in the selected graph.',
            default => self::safe($violation->kind()) . ' ' . self::json($violation->jsonSerialize()['facts']),
        };
    }

    private static function dependency(FileDependencyViolation $violation): string
    {
        return self::dependencyText(
            self::safe($violation->dependency->targetLabel),
            $violation->mood,
            $violation->dependency->cumulatedEdges,
        );
    }

    private static function diagram(DiagramViolation $violation): string
    {
        $source = self::safe($violation->source ?? '');
        $target = self::safe($violation->target ?? '');

        return match ($violation->difference) {
            DiagramDifference::MissingComponent => 'Diagram is missing component ' . $source . '.',
            DiagramDifference::ExtraComponent => 'Diagram contains absent component ' . $source . '.',
            DiagramDifference::MissingDependency => 'Diagram is missing dependency ' . $source . ' -> ' . $target . '.',
            DiagramDifference::ExtraDependency => 'Diagram contains absent dependency '
                . $source . ' -> ' . $target . '.',
            DiagramDifference::ForbiddenDependency => 'Diagram forbids dependency ' . $source . ' -> ' . $target . '.',
            DiagramDifference::UnexpectedAdherence => 'The slice graph adheres to the forbidden diagram.',
        };
    }

    private static function metric(MetricViolation $violation): string
    {
        $description = 'Metric ' . self::safe($violation->metric->label)
            . ' for ' . self::safe($violation->subjectName);
        if ($violation->actual->value === null) {
            return $description . ' is unavailable (' . self::safe($violation->actual->reason ?? '') . ').';
        }
        $relation = match ($violation->comparison) {
            MetricComparison::Below => 'be below',
            MetricComparison::Above => 'be above',
            MetricComparison::Equal => 'equal',
            MetricComparison::BelowOrEqual => 'be below or equal to',
            MetricComparison::AboveOrEqual => 'be above or equal to',
            MetricComparison::Predicate => 'satisfy',
        };
        $mood = $violation->mood === RuleMood::Should ? ' and should ' : ' and should not ';

        $expected = is_string($violation->expected) ? self::safe($violation->expected)
            : self::json($violation->expected);

        return $description . ' measured ' . self::json($violation->actual->value)
            . $mood . $relation . ' ' . $expected . '.';
    }

    /** @param non-empty-list<Edge> $edges */
    private static function dependencyText(string $target, RuleMood $mood, array $edges): string
    {
        $description = $mood === RuleMood::ShouldNot
            ? 'has a forbidden dependency on ' . $target
            : 'depends on ' . $target . ' outside the permitted targets';
        $evidence = [];
        foreach ($edges as $edge) {
            foreach ($edge->evidence as $item) {
                $kind = $item->kind->value;
                if ($item->line !== null) {
                    $kind .= ' at line ' . $item->line;
                }
                $evidence[] = $kind;
            }
        }

        return $description . ' (' . implode(', ', array_unique($evidence)) . ').';
    }

    private static function property(FilePropertyViolation $violation): string
    {
        $target = match ($violation->target) {
            'FileName' => 'file name',
            'Folder' => 'parent folder',
            default => 'path',
        };
        $relation = $violation->mood === RuleMood::Should ? ' fails to match ' : ' matches forbidden ';
        $patterns = [];
        foreach ($violation->patterns as $pattern) {
            $patterns[] = $pattern['syntax'] . ' ' . self::json($pattern['value']);
        }

        return $target . $relation . implode(' or ', $patterns) . '.';
    }

    private static function json(mixed $value): string
    {
        return self::safe(json_encode($value, JSON_THROW_ON_ERROR | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES));
    }

    private static function safe(string $value): string
    {
        return preg_replace_callback(
            '/[\p{Cc}\p{Cf}]/u',
            static fn (array $match): string => substr(json_encode($match[0], JSON_THROW_ON_ERROR), 1, -1),
            $value,
        ) ?? throw new TechnicalError('Cannot format architecture evidence.');
    }

    private static function wrap(string $description, string $prefix, int $width): string
    {
        $indent = str_repeat(' ', strlen($prefix));
        $line = $prefix;
        $lines = [];
        foreach (explode(' ', $description) as $word) {
            $candidate = rtrim($line) . ' ' . $word;
            if ($line !== $prefix && $line !== $indent && strlen($candidate) > $width) {
                $lines[] = rtrim($line);
                $line = $indent . $word;
            } else {
                $line = str_ends_with($line, ' ') ? $line . $word : $candidate;
            }
        }
        $lines[] = rtrim($line);

        return implode("\n", $lines);
    }
}
