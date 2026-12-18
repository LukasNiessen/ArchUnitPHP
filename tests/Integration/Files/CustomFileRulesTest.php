<?php

declare(strict_types=1);

namespace ArchUnitPHP\Tests\Integration\Files;

use ArchUnitPHP\ArchUnit;
use ArchUnitPHP\Common\Assertion\EmptyTestViolation;
use ArchUnitPHP\Files\Assertion\CustomFileViolation;
use ArchUnitPHP\Files\FileInfo;
use ArchUnitPHP\Files\FilePredicateError;
use ArchUnitPHP\Testing\ViolationFormatter;
use PHPUnit\Framework\TestCase;
use RuntimeException;

final class CustomFileRulesTest extends TestCase
{
    public function testThePredicateReceivesImmutableFileSnapshotData(): void
    {
        $selection = ArchUnit::projectFiles(dirname(__DIR__, 2) . '/Fixtures/Architecture');
        $seen = [];
        $predicate = static function (FileInfo $file) use (&$seen): bool {
            $seen[] = $file->path;

            return $file->name === 'Handler' && $file->directory === 'src/Api' && $file->extension === '.php'
                && str_contains($file->content, 'class Handler') && $file->linesOfCode > 1;
        };

        $api = $selection->inFolder('src/Api');
        $rule = $api->should()->adhereTo($predicate, 'API must use the handler convention.');
        self::assertSame([], $seen);
        self::assertSame([], $rule->check());
        self::assertSame(['src/Api/Handler.php'], $seen);

        $violations = $api->shouldNot()->adhereTo($predicate, "Custom\nmessage\033")->check();
        self::assertCount(1, $violations);
        self::assertInstanceOf(CustomFileViolation::class, $violations[0]);
        self::assertSame('Handler', $violations[0]->file->name);
        self::assertStringContainsString('Custom\nmessage\u001b', ViolationFormatter::format($violations));
        self::assertArrayNotHasKey('content', $violations[0]->jsonSerialize()['facts']);
        self::assertSame(['src/Api/Handler.php', 'src/Api/Handler.php'], $seen);
        self::assertInstanceOf(
            EmptyTestViolation::class,
            $selection->inPath('missing/**')->should()->adhereTo($predicate, 'Missing')->check()[0],
        );
        self::assertCount(2, $seen);
    }

    public function testInvalidPredicateReturnValueIsAUserError(): void
    {
        $rule = ArchUnit::projectFiles(dirname(__DIR__, 2) . '/Fixtures/Architecture')->inFolder('src/Api')
            ->should()->adhereTo(static fn (): string => 'yes', 'Expected a boolean.');
        $this->expectException(FilePredicateError::class);
        $rule->check();
    }

    public function testThrownPredicateExceptionRetainsItsCauseAndFile(): void
    {
        $rule = ArchUnit::projectFiles(dirname(__DIR__, 2) . '/Fixtures/Architecture')->inFolder('src/Api')
            ->should()->adhereTo(static fn (): never => throw new RuntimeException('fixture failure'), 'Expected.');

        try {
            $rule->check();
            self::fail('A predicate exception should fail the check.');
        } catch (FilePredicateError $error) {
            self::assertSame('src/Api/Handler.php', $error->sourcePath);
            self::assertSame('fixture failure', $error->getPrevious()?->getMessage());
        }
    }
}
