<?php

declare(strict_types=1);

namespace ArchUnitPHP\Tests\Integration\Files;

use ArchUnitPHP\ArchUnit;
use ArchUnitPHP\Common\Assertion\EmptyTestViolation;
use ArchUnitPHP\Common\Error\SourceError;
use ArchUnitPHP\Common\Error\UserError;
use ArchUnitPHP\Common\FluentApi\CheckOptions;
use ArchUnitPHP\Common\FluentApi\ExtractionStrictness;
use ArchUnitPHP\Common\Projection\ImportKind;
use ArchUnitPHP\Files\Assertion\FileDependencyViolation;
use PHPUnit\Framework\TestCase;

final class FileDependencyRulesTest extends TestCase
{
    public function testTheSameRuleGoesFromRedToGreenAfterSourceChanges(): void
    {
        $fixture = dirname(__DIR__, 2) . '/Fixtures/Architecture';
        $temporary = tempnam(sys_get_temp_dir(), 'archunitphp');
        self::assertIsString($temporary);
        unlink($temporary);
        mkdir($temporary);
        $directories = ['src', 'src/Api', 'src/Domain', 'src/Infrastructure'];
        $files = ['composer.json', 'src/Api/Handler.php', 'src/Domain/Storage.php', 'src/Domain/boot.php',
            'src/Infrastructure/Storage.php', 'src/Infrastructure/boot.php'];

        try {
            foreach ($directories as $directory) {
                mkdir($temporary . '/' . $directory);
            }
            foreach ($files as $file) {
                copy($fixture . '/' . $file, $temporary . '/' . $file);
            }

            $rule = ArchUnit::projectFiles($temporary)->inFolder('src/Api/**')
                ->shouldNot()->dependOnFiles()->inFolder('src/Infrastructure/**');
            $violations = $rule->check();
            self::assertCount(2, $violations);
            self::assertInstanceOf(FileDependencyViolation::class, $violations[0]);
            self::assertInstanceOf(FileDependencyViolation::class, $violations[1]);
            self::assertSame('src/Api/Handler.php', $violations[0]->location?->path);
            self::assertSame(7, $violations[0]->location->line);
            self::assertSame('src/Infrastructure/Storage.php', $violations[0]->dependency->targetLabel);
            self::assertSame(
                [ImportKind::ClassImport, ImportKind::Instantiation, ImportKind::TypeReference],
                $violations[0]->dependency->cumulatedEdges[0]->importKinds,
            );
            self::assertSame('src/Infrastructure/boot.php', $violations[1]->dependency->targetLabel);
            self::assertSame([ImportKind::Require], $violations[1]->dependency->cumulatedEdges[0]->importKinds);

            $handler = $temporary . '/src/Api/Handler.php';
            $source = file_get_contents($handler);
            self::assertIsString($source);
            file_put_contents($handler, str_replace('Infrastructure', 'Domain', $source));
            self::assertSame([], $rule->check());
        } finally {
            foreach ($files as $file) {
                if (is_file($temporary . '/' . $file)) {
                    unlink($temporary . '/' . $file);
                }
            }
            foreach (array_reverse($directories) as $directory) {
                rmdir($temporary . '/' . $directory);
            }
            rmdir($temporary);
        }
    }

    public function testPositiveDependencyRulesAreAnAllowlistAndHandleEmptySelections(): void
    {
        $project = ArchUnit::projectFiles(dirname(__DIR__, 2) . '/Fixtures/Architecture');
        $api = $project->inFolder('src/Api');
        self::assertSame([], $api->should()->dependOnFiles()->inFolder('src/Infrastructure')->check());
        self::assertCount(2, $api->should()->dependOnFiles()->inFolder('src/Domain')->check());
        self::assertCount(2, $api->should()->dependOnFiles()->inFolder('missing')->check());
        self::assertSame([], $api->shouldNot()->dependOnFiles()->inFolder('missing')->check());
        $empty = $project->inFile('src/NotFound.php')->should()->dependOnFiles()->inFolder('src');
        self::assertInstanceOf(EmptyTestViolation::class, $empty->check()[0]);
        self::assertSame([], $empty->check(new CheckOptions(allowEmptyTests: true)));
        self::assertSame([], $project->inFolder('src/Domain')->should()->dependOnFiles()->inFolder('missing')->check());
    }

    public function testUnknownReferencePreventsAnApparentPassingRule(): void
    {
        $rule = ArchUnit::projectFiles(dirname(__DIR__, 2) . '/Fixtures/Includes')
            ->inFile('src/Caller.php')->shouldNot()->dependOnFiles()->inFolder('missing');
        self::assertSame([], $rule->check(new CheckOptions(strictness: ExtractionStrictness::Permissive)));
        $this->expectException(SourceError::class);
        $rule->check();
    }

    public function testObjectSelectorIsRequired(): void
    {
        $this->expectException(UserError::class);
        ArchUnit::projectFiles()->shouldNot()->dependOnFiles()->check();
    }
}
