<?php

declare(strict_types=1);

namespace ArchUnitPHP\Tests\Unit\Common\Matching;

use ArchUnitPHP\Common\Error\UserError;
use ArchUnitPHP\Common\Matching\MatchTarget;
use ArchUnitPHP\Common\Matching\Pattern;
use ArchUnitPHP\Common\Matching\PatternSet;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

final class PatternTest extends TestCase
{
    #[DataProvider('globs')]
    public function testGlobSemantics(string $glob, string $subject, bool $matches): void
    {
        self::assertSame($matches, Pattern::glob($glob)->matches($subject));
    }

    /** @return iterable<string, array{string, string, bool}> */
    public static function globs(): iterable
    {
        yield 'star stays in file segment' => ['src/*.php', 'src/Api.php', true];
        yield 'star cannot cross directories' => ['src/*.php', 'src/Nested/Api.php', false];
        yield 'double star spans folders' => ['src/**/*.php', 'src/Nested/Api.php', true];
        yield 'double star spans zero folders' => ['src/**/*.php', 'src/Api.php', true];
        yield 'folder plus descendants includes folder itself' => ['src/Api/**', 'src/Api', true];
        yield 'root folders can match double star' => ['**', '', true];
        yield 'unicode character' => ['caf?.php', 'café.php', true];
        yield 'glob does not fold case' => ['café.php', 'Café.php', false];
        yield 'escape star and question mark' => ['\\*\\?.php', '*?.php', true];
        yield 'escape backslash' => ['foo\\\\bar', 'foo\\bar', true];
        yield 'regex metacharacters are quoted' => ['a[1].(x)~.php', 'a[1].(x)~.php', true];
        yield 'ends are anchored' => ['*.php', "a.php\n", false];
    }

    public function testRegexUsesExplicitPcreFlags(): void
    {
        self::assertTrue(Pattern::regex('~^café\.php$~iu')->matches('CAFÉ.php'));
    }

    public function testSelectorsOrTheirPatternsAndAndRepeatedCalls(): void
    {
        $names = PatternSet::all()->with(MatchTarget::FileName, 'Api.php', 'Controller.php');
        $api = $names->with(MatchTarget::Folder, 'src/Api/**');
        $default = $names->with(MatchTarget::Folder, 'src');

        self::assertTrue($names->matches(static fn (): string => 'unknown/Api.php'));
        self::assertTrue($api->matches(static fn (): string => 'src\\Api\\Controller.php'));
        self::assertFalse($api->matches(static fn (): string => 'src/Api/Database.php'));
        self::assertFalse($api->matches(static fn (): string => 'src/Database/Api.php'));
        self::assertTrue($default->matches(static fn (): string => 'src/Api.php'));
    }

    public function testMatchesPhpNamespaceGlobsWithNativeSeparators(): void
    {
        $selector = PatternSet::all()->with(MatchTarget::NamespaceName, 'App\\Domain\\**');

        self::assertTrue($selector->matches(static fn (): string => '\\App\\Domain\\Nested'));
        self::assertFalse($selector->matches(static fn (): string => 'App\\Database'));
        self::assertFalse($selector->matches(static fn (): ?string => null));
    }

    #[DataProvider('invalidPatterns')]
    public function testRejectsInvalidPatterns(string $pattern, bool $regex): void
    {
        $this->expectException(UserError::class);

        $regex ? Pattern::regex($pattern) : Pattern::glob($pattern);
    }

    /** @return iterable<array{string, bool}> */
    public static function invalidPatterns(): iterable
    {
        yield ['', false];
        yield ['', true];
        yield ['~[~', true];
        yield ['a\\x', false];
        yield ['a\\', false];
        yield ["\xFF", false];
    }
}
