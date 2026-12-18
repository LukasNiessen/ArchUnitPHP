<?php

declare(strict_types=1);

namespace ArchUnitPHP\Tests\Integration\Files;

use ArchUnitPHP\ArchUnit;
use ArchUnitPHP\Common\Assertion\CycleViolation;
use ArchUnitPHP\Common\Assertion\EmptyTestViolation;
use ArchUnitPHP\Common\Assertion\MissingCycleViolation;
use ArchUnitPHP\Common\Error\IncompleteAnalysis;
use ArchUnitPHP\Common\FluentApi\CheckOptions;
use ArchUnitPHP\Common\FluentApi\ExtractionStrictness;
use ArchUnitPHP\Common\Projection\CycleOptions;
use PHPUnit\Framework\TestCase;

final class FileCycleRulesTest extends TestCase
{
    public function testTheSelectedFileGraphMustHaveNoCycles(): void
    {
        $files = ArchUnit::projectFiles(dirname(__DIR__, 2) . '/Fixtures/Cycles');
        $violations = $files->should()->haveNoCycles()->check();
        self::assertCount(1, $violations);
        self::assertInstanceOf(CycleViolation::class, $violations[0]);
        self::assertSame(['src/A.php', 'src/B.php', 'src/A.php'], $violations[0]->cycle->path);
        self::assertCount(2, $violations[0]->cycle->edges);
        self::assertSame(5, $violations[0]->cycle->edges[0]->cumulatedEdges[0]->evidence[0]->line);
        self::assertSame([], $files->shouldNot()->haveNoCycles()->check());

        $one = $files->inFile('src/A.php');
        self::assertSame([], $one->should()->haveNoCycles()->check());
        self::assertInstanceOf(MissingCycleViolation::class, $one->shouldNot()->haveNoCycles()->check()[0]);
        self::assertInstanceOf(
            EmptyTestViolation::class,
            $files->inPath('missing/**')->shouldNot()->haveNoCycles()->check()[0],
        );
        self::assertSame([], $files->inPath('missing/**')->should()->haveNoCycles()->check(
            new CheckOptions(allowEmptyTests: true),
        ));
    }

    public function testRealSelfLoopsAndCycleLimitsAreExplicit(): void
    {
        $files = ArchUnit::projectFiles(dirname(__DIR__, 2) . '/Fixtures/Cycles');
        $self = $files->inFile('src/Self.php')->should()->haveNoCycles(new CycleOptions(includeSelfLoops: true));
        $violations = $self->check();
        self::assertCount(1, $violations);
        self::assertInstanceOf(CycleViolation::class, $violations[0]);
        self::assertSame(['src/Self.php', 'src/Self.php'], $violations[0]->cycle->path);

        $limited = $files->should()->haveNoCycles(new CycleOptions(maxCycles: 1, includeSelfLoops: true))->check();
        self::assertCount(1, $limited);
        self::assertInstanceOf(CycleViolation::class, $limited[0]);
        self::assertTrue($limited[0]->truncated);
    }

    public function testUnknownEvidenceCannotProveTheAbsenceOfCycles(): void
    {
        $files = ArchUnit::projectFiles(dirname(__DIR__, 2) . '/Fixtures/Includes');
        $rule = $files->shouldNot()->haveNoCycles();
        self::assertInstanceOf(
            MissingCycleViolation::class,
            $rule->check(new CheckOptions(strictness: ExtractionStrictness::Permissive))[0],
        );
        $this->expectException(IncompleteAnalysis::class);
        $rule->check(new CheckOptions(strictness: ExtractionStrictness::Diagnostic));
    }
}
