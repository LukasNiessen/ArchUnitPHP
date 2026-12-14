<?php

declare(strict_types=1);

namespace ArchUnitPHP\Tests\Unit\Common\Source;

use ArchUnitPHP\Common\Source\ProjectRelativePath;
use InvalidArgumentException;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

final class ProjectRelativePathTest extends TestCase
{
    public function testNormalizesSeparatorsWithoutChangingCaseOrUnicode(): void
    {
        $nested = new ProjectRelativePath('src\\Domain/Café.php');
        $root = new ProjectRelativePath('index.php');

        self::assertSame('src/Domain/Café.php', $nested->value);
        self::assertSame('index.php', $root->value);
    }

    #[DataProvider('invalidPaths')]
    public function testRejectsInvalidFileIdentities(string $path): void
    {
        $this->expectException(InvalidArgumentException::class);

        new ProjectRelativePath($path);
    }

    /** @return iterable<string, array{string}> */
    public static function invalidPaths(): iterable
    {
        yield 'empty' => [''];
        yield 'Unix absolute' => ['/src/Domain.php'];
        yield 'Windows absolute' => ['C:\\src\\Domain.php'];
        yield 'Windows drive relative' => ['c:Domain.php'];
        yield 'Windows network share' => ['\\\\server\\share\\Domain.php'];
        yield 'parent segment' => ['src/../Domain.php'];
        yield 'current directory segment' => ['./Domain.php'];
        yield 'doubled separator' => ['src//Domain.php'];
        yield 'trailing separator' => ['src/'];
        yield 'null byte' => ["src/\0Domain.php"];
        yield 'invalid UTF-8' => ["src/\xFF.php"];
    }
}
