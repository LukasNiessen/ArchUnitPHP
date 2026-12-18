<?php

declare(strict_types=1);

namespace ArchUnitPHP\Tests\Integration\Files;

use ArchUnitPHP\ArchUnit;
use ArchUnitPHP\Common\Error\SourceError;
use ArchUnitPHP\Common\FluentApi\RuleMood;
use ArchUnitPHP\Common\Projection\GraphMappers;
use ArchUnitPHP\Common\Projection\GraphProjector;
use PHPUnit\Framework\TestCase;

final class FileSelectionTest extends TestCase
{
    public function testSelectsFilesAndCanBranchAnExistingBuilder(): void
    {
        $root = dirname(__DIR__, 2) . '/Fixtures/Targets';
        $base = ArchUnit::projectFiles($root)->inFolder('src');
        $one = $base->withName('Local.php', 'Consumer.php')->inFile('src\\Local.php');
        $two = $base->inPath('src/I*.php');
        $analysis = $base->project->analyze();
        $graph = GraphProjector::project($analysis->graph, GraphMappers::perInternalEdge());

        self::assertSame(['src/Consumer.php', 'src/Island.php', 'src/Local.php'], $base->selectedFiles($graph));
        self::assertSame(['src/Local.php'], $one->selectedFiles($graph));
        self::assertSame(['src/Island.php'], $two->selectedFiles($graph));
    }

    public function testInvalidSourceLocationRemainsLazy(): void
    {
        $builder = ArchUnit::files(__DIR__ . '/does-not-exist')->withName('*.php');
        self::assertSame($builder->project, $builder->inFolder('src')->project);

        $this->expectException(SourceError::class);
        $builder->project->analyze();
    }

    public function testMoodsReuseTheSelectionAndHaveOppositeSemantics(): void
    {
        $selection = ArchUnit::projectFiles()->inFolder('src');
        $positive = $selection->should();
        $negative = $selection->shouldNot();

        self::assertSame($selection, $positive->subjects);
        self::assertSame($selection, $negative->subjects);
        self::assertSame(RuleMood::Should, $positive->mood);
        self::assertSame(RuleMood::ShouldNot, $negative->mood);
        self::assertTrue($positive->mood->accepts(true));
        self::assertFalse($negative->mood->accepts(true));
        self::assertTrue($negative->mood->accepts(false));
        self::assertFalse($positive->mood->accepts(false));
    }
}
