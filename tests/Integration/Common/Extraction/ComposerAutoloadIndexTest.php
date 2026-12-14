<?php

declare(strict_types=1);

namespace ArchUnitPHP\Tests\Integration\Common\Extraction;

use ArchUnitPHP\Common\Extraction\AstExtractor;
use ArchUnitPHP\Common\Extraction\AutoloadStatus;
use ArchUnitPHP\Common\Extraction\ComposerAutoloadIndex;
use ArchUnitPHP\Common\Source\ProjectLocator;
use PHPUnit\Framework\TestCase;

final class ComposerAutoloadIndexTest extends TestCase
{
    public function testResolvesStaticComposerInputsAndDistinguishesUncertainty(): void
    {
        $root = dirname(__DIR__, 3) . '/Fixtures/Autoload';
        $project = (new ProjectLocator())->locate($root);
        $extractor = new AstExtractor();
        $facts = [];
        foreach ($project->paths() as $path) {
            $facts[$path] = $extractor->extract($path, $project->read($path));
        }

        $index = new ComposerAutoloadIndex($project->manifest, $facts);
        self::assertSame(['primary/Correct.php'], $index->lookup('Fixture\\Psr\\Correct')->paths);
        self::assertSame(AutoloadStatus::Found, $index->lookup('Fixture\\Psr\\Correct')->status);
        self::assertSame(['legacy/Legacy/Worker.php'], $index->lookup('Legacy\\Worker')->paths);
        self::assertSame(['extras/First/lib/UniqueService.inc'], $index->lookup('Classmap\\UniqueService')->paths);
        self::assertSame(AutoloadStatus::CaseMismatch, $index->lookup('Fixture\\Psr\\WrongCase')->status);
        self::assertSame(AutoloadStatus::CaseMismatch, $index->lookup('fixture\\Psr\\Correct')->status);
        self::assertSame(AutoloadStatus::Missing, $index->lookup('Fixture\\Psr\\Absent')->status);
        self::assertSame(AutoloadStatus::Unconfigured, $index->lookup('Classmap\\Shadow')->status);
        self::assertArrayNotHasKey('extras/First/Outside.php', $facts);
        self::assertSame(['bootstrap.php'], $index->files);

        $duplicate = $index->lookup('Classmap\\Duplicate');
        self::assertSame(AutoloadStatus::Ambiguous, $duplicate->status);
        self::assertSame(['extras/First/lib/Duplicate.php', 'extras/Second/lib/Duplicate.php'], $duplicate->paths);
        $overlap = $index->lookup('Fixture\\Psr\\Thing');
        self::assertSame(AutoloadStatus::Ambiguous, $overlap->status);
        self::assertSame(['primary/Thing.php', 'secondary/Thing.php'], $overlap->paths);

        self::assertSame(['spec/Support.php'], $index->lookup('Fixture\\Spec\\Support')->paths);
        $production = new ComposerAutoloadIndex($project->manifest, $facts, includeDev: false);
        self::assertSame(AutoloadStatus::Unconfigured, $production->lookup('Fixture\\Spec\\Support')->status);
    }
}
