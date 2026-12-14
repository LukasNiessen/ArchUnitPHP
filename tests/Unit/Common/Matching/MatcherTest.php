<?php

declare(strict_types=1);

namespace ArchUnitPHP\Tests\Unit\Common\Matching;

use ArchUnitPHP\Common\Error\TechnicalError;
use ArchUnitPHP\Common\Error\UserError;
use ArchUnitPHP\Common\Matching\Matcher;
use ArchUnitPHP\Common\Matching\Pattern;
use PHPUnit\Framework\TestCase;

final class MatcherTest extends TestCase
{
    public function testFactoriesChooseTheAppropriatePartOfTheCandidate(): void
    {
        $path = 'src\\Api\\Order.php';

        self::assertTrue(Matcher::fileName('Order.php')->matches($path));
        self::assertTrue(Matcher::folder('src/Api')->matches($path));
        self::assertTrue(Matcher::path('src/Api/Order.php')->matches($path));
        self::assertTrue(Matcher::namespace('App\\**')->matches('\\App\\Domain'));
        self::assertTrue(Matcher::typeName('App\\**\\Order')->matches('App\\Domain\\Order'));
        self::assertFalse(Matcher::typeName('Order')->matches('App\\Domain\\Order'));
    }

    public function testMatcherCanBeReusedAcrossManyCandidates(): void
    {
        $source = Matcher::path('src/**/*.php', Pattern::regex('~\Alib/[A-Z][a-z]+\.php\z~'));
        $matches = 0;
        for ($index = 0; $index < 4000; $index++) {
            $candidate = $index % 2 === 0 ? "src/Domain/Module$index.php" : "tests/Module$index.php";
            $matches += (int) $source->matches($candidate);
        }

        self::assertSame(2000, $matches);
        self::assertTrue($source->matches('lib/Facade.php'));
    }

    public function testRegexResourceFailureIsVisible(): void
    {
        $matcher = Matcher::fileName(Pattern::regex('~(*NO_JIT)(*LIMIT_MATCH=10)\A(a+)+\z~'));

        $this->expectException(TechnicalError::class);

        $matcher->matches(str_repeat('a', 100) . '!');
    }

    public function testMatcherRejectsAnEmptySelection(): void
    {
        $this->expectException(UserError::class);

        Matcher::folder();
    }
}
