<?php

declare(strict_types=1);

namespace ArchUnitPHP\Tests\Integration\Files;

use ArchUnitPHP\ArchUnit;
use ArchUnitPHP\Common\Assertion\EmptyTestViolation;
use ArchUnitPHP\Common\FluentApi\CheckOptions;
use PHPUnit\Framework\TestCase;
use RuntimeException;

final class EmptySelectionContractTest extends TestCase
{
    public function testEveryFileTerminalRejectsEmptySubjectsByDefault(): void
    {
        $files = ArchUnit::projectFiles(dirname(__DIR__, 2) . '/Fixtures/Architecture');
        $empty = $files->inPath('not-present/**');
        $allowEmpty = new CheckOptions(allowEmptyTests: true);
        foreach ([$empty->should(), $empty->shouldNot()] as $mood) {
            $rules = [
                $mood->haveName('*'),
                $mood->beInFolder('src'),
                $mood->beInPath('src/**'),
                $mood->dependOnFiles()->inFolder('src'),
                $mood->dependOnExternalModules()->matching('**'),
                $mood->haveNoCycles(),
                $mood->adhereTo(static fn (): never => throw new RuntimeException('called'), 'Custom predicate'),
            ];
            foreach ($rules as $rule) {
                $violations = $rule->check();
                self::assertCount(1, $violations);
                self::assertInstanceOf(EmptyTestViolation::class, $violations[0]);
                self::assertSame([], $rule->check($allowEmpty));
            }
        }

        $ordinary = $files->inFolder('src/Api')->shouldNot()->dependOnFiles()->inFolder('src/Infrastructure');
        self::assertCount(2, $ordinary->check($allowEmpty));
    }
}
