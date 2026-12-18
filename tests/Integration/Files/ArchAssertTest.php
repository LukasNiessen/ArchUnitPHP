<?php

declare(strict_types=1);

namespace ArchUnitPHP\Tests\Integration\Files;

use ArchUnitPHP\ArchUnit;
use ArchUnitPHP\Common\Error\SourceError;
use ArchUnitPHP\Common\FluentApi\CheckOptions;
use ArchUnitPHP\Testing\ArchAssert;
use ArchUnitPHP\Testing\ArchitectureAssertionFailed;
use PHPUnit\Framework\TestCase;

final class ArchAssertTest extends TestCase
{
    public function testFrameworkIndependentHelperShowsEvidenceAndTestCallSite(): void
    {
        $rule = ArchUnit::projectFiles(dirname(__DIR__, 2) . '/Fixtures/Architecture')->inFolder('src/Api')
            ->shouldNot()->dependOnFiles()->inFolder('src/Infrastructure');
        ArchAssert::fails($rule);

        try {
            ArchAssert::passes($rule);
            self::fail('The boundary must fail.');
        } catch (ArchitectureAssertionFailed $failure) {
            self::assertCount(2, $failure->violations);
            self::assertStringContainsString('src/Api/Handler.php:7', $failure->getMessage());
            self::assertStringContainsString('src/Infrastructure/Storage.php', $failure->getMessage());
            self::assertSame(__FILE__, $failure->getTrace()[0]['file'] ?? null);
        }
    }

    public function testFailsRequiresARealViolation(): void
    {
        $rule = ArchUnit::projectFiles(dirname(__DIR__, 2) . '/Fixtures/Architecture')
            ->inFolder('missing')->should()->haveName('*');
        $options = new CheckOptions(allowEmptyTests: true);
        ArchAssert::passes($rule, $options);

        $this->expectException(ArchitectureAssertionFailed::class);
        $this->expectExceptionMessage('Expected an architecture violation');
        ArchAssert::fails($rule, $options);
    }

    public function testTechnicalFailuresRemainTechnicalFailures(): void
    {
        $rule = ArchUnit::projectFiles(__DIR__ . '/missing')->should()->haveName('*');

        $this->expectException(SourceError::class);
        ArchAssert::fails($rule);
    }
}
