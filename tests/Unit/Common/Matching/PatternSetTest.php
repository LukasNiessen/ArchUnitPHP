<?php

declare(strict_types=1);

namespace ArchUnitPHP\Tests\Unit\Common\Matching;

use ArchUnitPHP\Common\Matching\MatchTarget;
use ArchUnitPHP\Common\Matching\Pattern;
use ArchUnitPHP\Common\Matching\PatternSet;
use PHPUnit\Framework\TestCase;

final class PatternSetTest extends TestCase
{
    public function testExclusionsAreOrCombinedAfterAllPositiveSelectors(): void
    {
        $base = PatternSet::all()->with(MatchTarget::Path, 'src/**', 'lib/**');
        $filtered = $base->except(MatchTarget::Path, 'src/Generated/**')
            ->with(MatchTarget::FileName, '*.php')->except(MatchTarget::Path, 'Ignored.php', 'Skip.php')
            ->except(MatchTarget::Path, Pattern::literal('Another.php'));
        self::assertTrue($filtered->matches(static fn (): string => 'src/Good.php'));
        self::assertTrue($filtered->matches(static fn (): string => 'lib/Good.php'));
        $excluded = ['src/Generated/Good.php', 'src/Ignored.php', 'lib/Skip.php', 'lib/Another.php', 'src/Good.txt'];
        foreach ($excluded as $path) {
            self::assertFalse($filtered->matches(static fn (): string => $path));
        }
        self::assertTrue($base->matches(static fn (): string => 'src/Generated/Good.php'));
        $before = PatternSet::all()->except(MatchTarget::Path, 'src/Generated/**')->with(MatchTarget::Path, 'src/**');
        self::assertFalse($before->matches(static fn (): string => 'src/Generated/Good.php'));
        self::assertTrue($before->matches(static fn (): string => 'src/Good.php'));
    }

    public function testExclusionsUseAnyCandidateOnMultiValuedSelectors(): void
    {
        $base = PatternSet::all()->with(MatchTarget::Attribute, 'App\\**');
        $filtered = $base->except(MatchTarget::TypeName, 'App\\Internal');
        $attributes = static fn (): array => ['App\\Public', 'App\\Internal'];
        self::assertTrue($base->matches($attributes));
        self::assertFalse($filtered->matches($attributes));
        self::assertTrue($filtered->matches(static fn (): array => ['App\\Public']));
        $missing = PatternSet::all()->excluding(MatchTarget::Attribute, 'App\\**');
        self::assertTrue($missing->matches(static fn (): null => null));
    }
}
