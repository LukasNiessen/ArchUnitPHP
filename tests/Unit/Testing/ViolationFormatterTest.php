<?php

declare(strict_types=1);

namespace ArchUnitPHP\Tests\Unit\Testing;

use ArchUnitPHP\Common\Assertion\EmptyTestViolation;
use ArchUnitPHP\Common\Assertion\RuleMetadata;
use ArchUnitPHP\Common\Error\UserError;
use ArchUnitPHP\Common\FluentApi\RuleMood;
use ArchUnitPHP\Common\Matching\Matcher;
use ArchUnitPHP\Common\Projection\DependencyEvidence;
use ArchUnitPHP\Common\Projection\Edge;
use ArchUnitPHP\Common\Projection\ImportKind;
use ArchUnitPHP\Common\Projection\ProjectedEdge;
use ArchUnitPHP\Common\Projection\TargetKind;
use ArchUnitPHP\Files\Assertion\FileDependencyViolation;
use ArchUnitPHP\Files\Assertion\FilePropertyViolation;
use ArchUnitPHP\Testing\ViolationFormatter;
use PHPUnit\Framework\TestCase;

final class ViolationFormatterTest extends TestCase
{
    public function testRationaleMetadataIsImmutableAndGroupsDistinctReasons(): void
    {
        $original = new RuleMetadata('files.have-name');
        $first = $original->because('Keep module names stable.');
        $second = $original->because("Document another reason.\n\033");
        self::assertSame(['id' => 'files.have-name'], $original->jsonSerialize());
        self::assertSame([
            'id' => 'files.have-name', 'rationale' => 'Keep module names stable.',
        ], $first->jsonSerialize());
        $empty = new EmptyTestViolation($first);
        self::assertSame($first->jsonSerialize(), $empty->jsonSerialize()['rule']);
        $formatted = ViolationFormatter::format([$empty, new EmptyTestViolation($second), $empty]);
        self::assertSame(2, substr_count($formatted, 'files.have-name'));
        self::assertSame(1, substr_count($formatted, 'Because Keep module names stable.'));
        self::assertStringContainsString('Because Document another reason.\n\u001b', $formatted);
        self::assertStringNotContainsString("\033", $formatted);
    }

    public function testInvalidRationalesAreUserErrors(): void
    {
        foreach (['', " \t\n", "\u{00a0}", "Invalid\0text", "\xFF"] as $invalid) {
            try {
                (new RuleMetadata('files.have-name'))->because($invalid);
                self::fail('An invalid rationale must be rejected.');
            } catch (UserError $error) {
                self::assertStringContainsString('rationale', $error->getMessage());
            }
        }
    }

    public function testGroupsSortsAndNumbersViolations(): void
    {
        $edge = new Edge('src/Api.php', 'src/DB.php', TargetKind::InternalFile, [
            new DependencyEvidence(ImportKind::ClassImport, 5),
            new DependencyEvidence(ImportKind::TypeReference, 9),
        ]);
        $dependency = new FileDependencyViolation(
            new RuleMetadata('files.depend-on-files'),
            new ProjectedEdge('src/Api.php', 'src/DB.php', [$edge]),
            RuleMood::ShouldNot,
        );
        $property = new FilePropertyViolation(
            new RuleMetadata('files.have-name'),
            'src/café.php',
            Matcher::fileName('Good.php'),
            RuleMood::Should,
        );
        $empty = new EmptyTestViolation(new RuleMetadata('types.have-name'));

        $expected = implode("\n", [
            '3 architecture violations.',
            'files.depend-on-files',
            '  1. src/Api.php:5 has a forbidden dependency on src/DB.php '
                . '(class-import at line 5, type-reference at line 9).',
            'files.have-name',
            '  2. src/café.php file name fails to match glob "Good.php".',
            'types.have-name',
            '  3. No subjects matched the rule selectors.',
        ]);
        self::assertSame($expected, ViolationFormatter::format([$empty, $property, $dependency]));
    }

    public function testTerminalTextEscapesControlsAndUsesExplicitColor(): void
    {
        $violation = new FilePropertyViolation(
            new RuleMetadata('files.have-name'),
            "src/f\n\033\u{202e}.php",
            Matcher::fileName('Good.php'),
            RuleMood::Should,
        );
        $plain = ViolationFormatter::format([$violation]);
        self::assertStringContainsString('src/f\n\u001b\u202e.php', $plain);
        self::assertStringNotContainsString("\033", $plain);
        self::assertStringContainsString(
            "\033[1mfiles.have-name\033[0m",
            ViolationFormatter::format([$violation], true),
        );

        $narrow = ViolationFormatter::format([$violation], width: 40);
        foreach (explode("\n", $narrow) as $line) {
            self::assertLessThanOrEqual(40, strlen($line));
        }
    }
}
