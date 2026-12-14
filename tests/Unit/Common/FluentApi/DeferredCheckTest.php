<?php

declare(strict_types=1);

namespace ArchUnitPHP\Tests\Unit\Common\FluentApi;

use ArchUnitPHP\Common\Assertion\EmptyTestViolation;
use ArchUnitPHP\Common\Assertion\RuleMetadata;
use ArchUnitPHP\Common\FluentApi\CheckOptions;
use ArchUnitPHP\Common\FluentApi\DeferredCheck;
use ArchUnitPHP\Common\FluentApi\ExtractionStrictness;
use ArchUnitPHP\Common\Matching\MatchTarget;
use ArchUnitPHP\Common\Matching\PatternSet;
use PHPUnit\Framework\TestCase;

final class DeferredCheckTest extends TestCase
{
    public function testBuildingAndBranchingRulesDefersTheirSourceReader(): void
    {
        $reads = 0;
        $readSources = static function () use (&$reads): array {
            $reads++;

            return ['src/Api/Orders.php'];
        };

        $assemble = static function (PatternSet $selection) use ($readSources): DeferredCheck {
            return new DeferredCheck(static function (CheckOptions $options) use ($selection, $readSources): array {
                foreach ($readSources() as $path) {
                    if ($selection->matches(static fn (): string => $path)) {
                        return [];
                    }
                }

                return $options->allowEmptyTests ? [] : [new EmptyTestViolation(new RuleMetadata('files.example'))];
            });
        };

        $files = PatternSet::all()->with(MatchTarget::Path, 'src/**/*.php');
        $api = $assemble($files->with(MatchTarget::Folder, 'src/Api'));
        $missing = $assemble($files->with(MatchTarget::Folder, 'src/Missing'));

        self::assertSame(0, $reads);
        self::assertSame([], $api->check());
        self::assertInstanceOf(EmptyTestViolation::class, $missing->check()[0]);
        self::assertSame([], $missing->check(new CheckOptions(allowEmptyTests: true)));
        self::assertSame(3, $reads);
    }

    public function testDefaultsAreExplicitAndAnOptionsObjectIsPassedThrough(): void
    {
        $seen = [];
        $check = new DeferredCheck(static function (CheckOptions $options) use (&$seen): array {
            $seen[] = $options;

            return [];
        });

        $check->check();
        $custom = new CheckOptions(clearGraphCache: true, strictness: ExtractionStrictness::Diagnostic);
        $check->check($custom);

        self::assertFalse($seen[0]->allowEmptyTests);
        self::assertFalse($seen[0]->clearGraphCache);
        self::assertNull($seen[0]->logger);
        self::assertSame(ExtractionStrictness::Strict, $seen[0]->strictness);
        self::assertSame($custom, $seen[1]);
    }
}
