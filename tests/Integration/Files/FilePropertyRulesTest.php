<?php

declare(strict_types=1);

namespace ArchUnitPHP\Tests\Integration\Files;

use ArchUnitPHP\ArchUnit;
use ArchUnitPHP\Common\Assertion\EmptyTestViolation;
use ArchUnitPHP\Common\FluentApi\CheckOptions;
use ArchUnitPHP\Common\Matching\Pattern;
use ArchUnitPHP\Files\Assertion\FilePropertyViolation;
use PHPUnit\Framework\TestCase;

final class FilePropertyRulesTest extends TestCase
{
    public function testEachUnaryPredicateSupportsBothMoods(): void
    {
        $files = ArchUnit::projectFiles(dirname(__DIR__, 2) . '/Fixtures/Targets')->inFolder('src');

        self::assertSame([], $files->should()->haveName(Pattern::regex('~^[A-Z].*\.php$~'))->check());
        self::assertSame([], $files->should()->beInFolder('src')->check());
        self::assertSame([], $files->should()->beInPath('src/**/*.php')->check());
        self::assertSame([], $files->shouldNot()->haveName('*.inc')->check());
        self::assertSame([], $files->shouldNot()->beInFolder('tests')->check());
        self::assertSame([], $files->shouldNot()->beInPath('vendor/**')->check());

        $mismatches = $files->should()->haveName('Local.php')->check();
        self::assertCount(2, $mismatches);
        self::assertInstanceOf(FilePropertyViolation::class, $mismatches[0]);
        self::assertSame('src/Consumer.php', $mismatches[0]->location?->path);
        self::assertSame('src/Island.php', $mismatches[1]->location?->path);
        self::assertSame([
            'target' => 'FileName',
            'mood' => 'should',
            'patterns' => [['syntax' => 'glob', 'value' => 'Local.php']],
        ], $mismatches[0]->jsonSerialize()['facts']);
        self::assertCount(3, $files->shouldNot()->beInFolder('src')->check());
        self::assertCount(3, $files->shouldNot()->beInPath('src/**')->check());
    }

    public function testEmptySubjectRequiresAnExplicitOptOut(): void
    {
        $rule = ArchUnit::files(dirname(__DIR__, 2) . '/Fixtures/Targets')
            ->inFolder('missing')->should()->haveName('*');
        self::assertInstanceOf(EmptyTestViolation::class, $rule->check()[0]);
        self::assertSame([], $rule->check(new CheckOptions(allowEmptyTests: true)));
    }
}
