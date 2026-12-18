<?php

declare(strict_types=1);

namespace ArchUnitPHP\Tests\Integration\Files;

use ArchUnitPHP\ArchUnit;
use ArchUnitPHP\Common\Error\IncompleteAnalysis;
use ArchUnitPHP\Common\FluentApi\CheckOptions;
use ArchUnitPHP\Common\FluentApi\ExtractionStrictness;
use ArchUnitPHP\Common\Projection\ImportKind;
use ArchUnitPHP\Common\Projection\TargetKind;
use ArchUnitPHP\Files\Assertion\ExternalDependencyViolation;
use PHPUnit\Framework\TestCase;

final class ExternalDependencyRulesTest extends TestCase
{
    public function testPlatformAndExtensionDependenciesUseModuleIdentities(): void
    {
        $files = ArchUnit::projectFiles(dirname(__DIR__, 2) . '/Fixtures/External');
        self::assertSame([], $files->should()->dependOnExternalModules()->matching('php', 'ext-*')->check());
        $violations = $files->shouldNot()->dependOnExternalModules()->matching('ext-*')->check();

        self::assertCount(1, $violations);
        self::assertInstanceOf(ExternalDependencyViolation::class, $violations[0]);
        self::assertSame('ext-date', $violations[0]->dependency->target);
        self::assertSame(TargetKind::ExtensionSymbol, $violations[0]->dependency->targetKind);
        self::assertSame(
            [ImportKind::ClassImport, ImportKind::Instantiation, ImportKind::TypeReference],
            $violations[0]->dependency->importKinds,
        );
        self::assertSame([], $files->shouldNot()->dependOnExternalModules()->matching('vendor/**')->check());

        $platform = $files->shouldNot()->dependOnExternalModules()->matching('php')->check();
        self::assertInstanceOf(ExternalDependencyViolation::class, $platform[0]);
        self::assertSame(TargetKind::PlatformSymbol, $platform[0]->dependency->targetKind);
    }

    public function testInstalledPackagesAndUnresolvedNamesRemainDistinct(): void
    {
        $files = ArchUnit::projectFiles(dirname(__DIR__, 2) . '/Fixtures/Targets')->inFile('src/Consumer.php');
        $rule = $files->shouldNot()->dependOnExternalModules()->matching('example/**');
        $violations = $rule->check(new CheckOptions(strictness: ExtractionStrictness::Diagnostic));
        self::assertCount(1, $violations);
        self::assertInstanceOf(ExternalDependencyViolation::class, $violations[0]);
        self::assertSame('example/library', $violations[0]->dependency->target);
        self::assertSame(TargetKind::ComposerPackage, $violations[0]->dependency->targetKind);
        self::assertSame([], $files->shouldNot()->dependOnExternalModules()->matching('example/not-installed')->check(
            new CheckOptions(strictness: ExtractionStrictness::Permissive),
        ));

        $this->expectException(IncompleteAnalysis::class);
        $rule->check();
    }
}
