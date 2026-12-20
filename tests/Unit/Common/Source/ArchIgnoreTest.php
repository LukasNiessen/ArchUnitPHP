<?php

declare(strict_types=1);

namespace ArchUnitPHP\Tests\Unit\Common\Source;

use ArchUnitPHP\Common\Matching\Pattern;
use ArchUnitPHP\Common\Source\ArchIgnore;
use PHPUnit\Framework\TestCase;

final class ArchIgnoreTest extends TestCase
{
    public function testOrderedRulesAreAnchoredToTheirPackageBoundary(): void
    {
        $root = new ArchIgnore([
            ['base' => '', 'pattern' => Pattern::glob('**/generated/**'), 'exclude' => true],
        ]);
        $local = new ArchIgnore([
            ['base' => 'packages/a', 'pattern' => Pattern::glob('src/generated/Keep.php'), 'exclude' => false],
            ['base' => 'packages/a', 'pattern' => Pattern::glob('src/Secret.php'), 'exclude' => true],
        ]);
        $combined = $root->followedBy($local);
        self::assertTrue($root->ignores('packages/a/src/generated/Keep.php'));
        self::assertFalse($combined->ignores('packages/a/src/generated/Keep.php'));
        self::assertTrue($combined->ignores('packages/ab/src/generated/Keep.php'));
        self::assertTrue($combined->ignores('packages/a/src/Secret.php'));
        self::assertFalse($combined->ignores('packages/ab/src/Secret.php'));
        self::assertFalse($combined->ignores('src/Secret.php'));
    }
}
