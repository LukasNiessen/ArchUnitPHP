<?php

declare(strict_types=1);

namespace ArchUnitPHP\Tests\Unit\Testing;

use ArchUnitPHP\Common\Assertion\EmptyTestViolation;
use ArchUnitPHP\Common\Assertion\RuleMetadata;
use ArchUnitPHP\Common\Error\TechnicalError;
use ArchUnitPHP\Common\FluentApi\CheckOptions;
use ArchUnitPHP\Common\FluentApi\DeferredCheck;
use ArchUnitPHP\Testing\PHPUnit\ArchitectureConstraint;
use PHPUnit\Framework\ExpectationFailedException;
use PHPUnit\Framework\TestCase;

final class ArchitectureConstraintTest extends TestCase
{
    public function testTheNativeFailureContainsTheReportAndEvaluatesTheRuleOnce(): void
    {
        $evaluations = 0;
        $rule = new DeferredCheck(static function (CheckOptions $options) use (&$evaluations): array {
            $evaluations++;

            return $options->allowEmptyTests ? [] : [new EmptyTestViolation(new RuleMetadata('files.check'))];
        });
        try {
            self::assertThat($rule, new ArchitectureConstraint());
            self::fail('The check should have failed.');
        } catch (ExpectationFailedException $failure) {
            self::assertStringContainsString('No subjects matched', $failure->getMessage());
            self::assertSame(1, $evaluations);
        }

        self::assertThat($rule, new ArchitectureConstraint(expectPassing: false));
        self::assertSame(2, $evaluations);
        self::assertThat($rule, new ArchitectureConstraint(options: new CheckOptions(allowEmptyTests: true)));
        self::assertSame(3, $evaluations);
    }

    public function testTechnicalFailuresAreNotConvertedToAssertionFailures(): void
    {
        $rule = new DeferredCheck(static fn (): never => throw new TechnicalError('incomplete analysis'));

        $this->expectException(TechnicalError::class);
        self::assertThat($rule, new ArchitectureConstraint());
    }
}
