<?php

declare(strict_types=1);

namespace ArchUnitPHP\Tests\Integration\Common\Extraction;

use ArchUnitPHP\Common\Extraction\AstExtractor;
use ArchUnitPHP\Common\Extraction\IncludeResolver;
use ArchUnitPHP\Common\Extraction\IncludeStatus;
use ArchUnitPHP\Common\Projection\ImportKind;
use ArchUnitPHP\Common\Source\ProjectLocator;
use PHPUnit\Framework\TestCase;

final class IncludeResolverTest extends TestCase
{
    public function testSeparatesResolvedIncludesFromMissingDynamicAndUnanalyzedInputs(): void
    {
        $root = dirname(__DIR__, 3) . '/Fixtures/Includes';
        $project = (new ProjectLocator())->locate($root);
        $facts = (new AstExtractor())->extract('src/Caller.php', $project->read('src/Caller.php'));
        $resolver = new IncludeResolver($project);

        $actual = [];
        foreach ($facts->includes as $reference) {
            $resolved = $resolver->resolve($reference);
            $actual[] = [$reference->location->line, $reference->kind, $resolved->status, $resolved->target];
        }

        self::assertSame([
            [5, ImportKind::Include, IncludeStatus::Resolved, 'src/Target.php'],
            [6, ImportKind::IncludeOnce, IncludeStatus::Resolved, 'src/Target.php'],
            [7, ImportKind::Require, IncludeStatus::Missing, 'src/Missing.php'],
            [8, ImportKind::RequireOnce, IncludeStatus::NotAnalyzed, 'lib/Target.php'],
            [9, ImportKind::Include, IncludeStatus::OutsideProject, null],
            [10, ImportKind::Include, IncludeStatus::ContextDependent, null],
            [11, ImportKind::Include, IncludeStatus::ContextDependent, null],
            [12, ImportKind::Include, IncludeStatus::Dynamic, null],
            [13, ImportKind::Include, IncludeStatus::Resource, 'https://example.invalid/component.php'],
            [14, ImportKind::Include, IncludeStatus::Resolved, 'src/Caller.php'],
        ], $actual);
    }

    public function testExplicitIncludeContextUsesTheDifferentPhpSearchOrders(): void
    {
        $root = dirname(__DIR__, 3) . '/Fixtures/Includes';
        $project = (new ProjectLocator())->locate($root);
        $facts = (new AstExtractor())->extract('src/Caller.php', $project->read('src/Caller.php'));
        $fromRoot = new IncludeResolver($project, workingDirectory: '.', includePath: []);
        $fromSource = new IncludeResolver($project, workingDirectory: 'src', includePath: ['lib']);

        self::assertSame('src/Target.php', $fromRoot->resolve($facts->includes[5])->target);
        self::assertSame(IncludeStatus::Missing, $fromRoot->resolve($facts->includes[6])->status);
        self::assertSame(IncludeStatus::NotAnalyzed, $fromSource->resolve($facts->includes[5])->status);
        self::assertSame('lib/Target.php', $fromSource->resolve($facts->includes[5])->target);
        self::assertSame('src/Target.php', $fromSource->resolve($facts->includes[6])->target);
    }
}
