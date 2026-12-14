<?php

declare(strict_types=1);

namespace ArchUnitPHP\Tests\Integration\Common\Extraction;

use ArchUnitPHP\Common\Extraction\AstExtractor;
use ArchUnitPHP\Common\Extraction\ComposerAutoloadIndex;
use ArchUnitPHP\Common\Extraction\ResolutionStatus;
use ArchUnitPHP\Common\Extraction\SymbolDeclaration;
use ArchUnitPHP\Common\Extraction\SymbolResolver;
use ArchUnitPHP\Common\Source\ProjectLocator;
use PHPUnit\Framework\TestCase;

final class SymbolResolverTest extends TestCase
{
    public function testAliasesQualifiedNamesAndNamespaceFallbackUsePhpRules(): void
    {
        $code = file_get_contents(dirname(__DIR__, 3) . '/Fixtures/Resolution/Consumer.php');
        self::assertIsString($code);
        $extractor = new AstExtractor();
        $consumer = $extractor->extract('src/Consumer.php', $code);
        $project = [
            $consumer,
            $extractor->extract('src/Local.php', '<?php namespace Fixture\Consumer; class Local {}'),
            $extractor->extract('src/Primary.php', '<?php namespace Fixture\Consumer; function primary() {}'),
            $extractor->extract('src/Globals.php', <<<'PHP'
                <?php function primary() {} function fallback() {} const VALUE = 1;
                PHP),
            $extractor->extract('lib/Item.php', <<<'PHP'
                <?php namespace Fixture\Library;
                class Item {}
                function makeItem() {}
                const CAPACITY = 3;
                PHP),
        ];
        $resolver = new SymbolResolver($project);

        $result = [];
        foreach ($consumer->references as $reference) {
            $result[$reference->importKind->value . ':' . $reference->name][] = $resolver->resolve($reference);
        }

        self::assertCount(2, $result['instantiation:Fixture\\Library\\Item']);
        $paths = [
            'instantiation:Fixture\\Library\\Item' => 'lib/Item.php',
            'instantiation:Fixture\\Consumer\\Local' => 'src/Local.php',
            'function-call:Fixture\\Consumer\\PRIMARY' => 'src/Primary.php',
            'function-call:Fixture\\Consumer\\fallback' => 'src/Globals.php',
        ];
        foreach ($paths as $reference => $expectedPath) {
            foreach ($result[$reference] as $resolution) {
                self::assertSame($expectedPath, $resolution->target()?->location->path);
            }
        }

        $names = [
            'function-import:Fixture\\Library\\makeItem' => 'Fixture\\Library\\makeItem',
            'function-call:Fixture\\Library\\makeItem' => 'Fixture\\Library\\makeItem',
            'constant-import:Fixture\\Library\\CAPACITY' => 'Fixture\\Library\\CAPACITY',
            'constant-reference:Fixture\\Consumer\\VALUE' => 'VALUE',
        ];
        foreach ($names as $reference => $expectedName) {
            self::assertSame($expectedName, $result[$reference][0]->target()?->name);
        }

        foreach (['constant-reference:Fixture\\Consumer\\value', 'function-call:Fixture\\Consumer\\unknown'] as $name) {
            self::assertSame(ResolutionStatus::Unresolved, $result[$name][0]->status);
        }
    }

    public function testKeepsDuplicateDeclarationsAndAutoloadCaseMismatchesVisible(): void
    {
        $root = dirname(__DIR__, 3) . '/Fixtures/Autoload';
        $project = (new ProjectLocator())->locate($root);
        $extractor = new AstExtractor();
        $facts = [];
        foreach (array_reverse($project->paths()) as $path) {
            $facts[$path] = $extractor->extract($path, $project->read($path));
        }
        $index = new ComposerAutoloadIndex($project->manifest, $facts);
        $resolver = new SymbolResolver($facts, $index);
        $client = $extractor->extract('Client.php', '<?php new \Fixture\Psr\Thing(); new \Fixture\Psr\WrongCase();');

        $duplicate = $resolver->resolve($client->references[0]);
        self::assertSame(ResolutionStatus::Ambiguous, $duplicate->status);
        self::assertNull($duplicate->target());
        self::assertSame(
            ['primary/Thing.php', 'secondary/Thing.php'],
            array_map(static fn (SymbolDeclaration $d): string => $d->location->path, $duplicate->candidates),
        );

        $mismatch = $resolver->resolve($client->references[1]);
        self::assertSame(ResolutionStatus::CaseMismatch, $mismatch->status);
        self::assertNull($mismatch->target());
        self::assertSame('primary/wrongCase.php', $mismatch->candidates[0]->location->path);
    }
}
