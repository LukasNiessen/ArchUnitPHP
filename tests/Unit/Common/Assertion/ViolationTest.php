<?php

declare(strict_types=1);

namespace ArchUnitPHP\Tests\Unit\Common\Assertion;

use ArchUnitPHP\Common\Assertion\EmptyTestViolation;
use ArchUnitPHP\Common\Assertion\RuleMetadata;
use ArchUnitPHP\Common\Assertion\Violation;
use ArchUnitPHP\Common\Source\SourceLocation;
use PHPUnit\Framework\TestCase;

final class ViolationTest extends TestCase
{
    public function testEmptyViolationSerializesFactsAndComparesAsAValue(): void
    {
        $violation = new EmptyTestViolation(new RuleMetadata('files.depend-on-files'));

        self::assertSame([
            'kind' => 'empty-test',
            'rule' => ['id' => 'files.depend-on-files'],
            'location' => null,
            'facts' => [],
        ], $violation->jsonSerialize());
        self::assertTrue($violation->equals(new EmptyTestViolation(new RuleMetadata('files.depend-on-files'))));
        self::assertFalse($violation->equals(new EmptyTestViolation(new RuleMetadata('files.have-name'))));
    }

    public function testSortsLocationsWithStablePathsAndNumericSourceLines(): void
    {
        $make = static fn (string $path, int $line): Violation => new readonly class (
            new RuleMetadata('files.depend-on-files'),
            new SourceLocation($path, $line),
        ) extends Violation {
            public function __construct(RuleMetadata $rule, SourceLocation $location)
            {
                parent::__construct($rule, $location);
            }

            public function kind(): string
            {
                return 'forbidden-dependency';
            }

            protected function facts(): array
            {
                return ['target' => 'src/Forbidden.php'];
            }
        };

        $sources = [$make('src\\Api.php', 10), $make('src/Worker.php', 1), $make('src/Api.php', 2)];
        usort($sources, static fn (Violation $left, Violation $right): int => $left->compare($right));

        self::assertSame([2, 10, 1], array_map(static fn (Violation $v): ?int => $v->location?->line, $sources));
        self::assertSame(
            ['path' => 'src/Api.php', 'line' => 2, 'column' => null],
            $sources[0]->jsonSerialize()['location'],
        );
    }
}
