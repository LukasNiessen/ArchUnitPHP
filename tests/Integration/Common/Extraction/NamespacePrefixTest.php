<?php

declare(strict_types=1);

namespace ArchUnitPHP\Tests\Integration\Common\Extraction;

use ArchUnitPHP\ArchUnit;
use ArchUnitPHP\Common\Extraction\AnalysisOptions;
use ArchUnitPHP\Common\Extraction\AstExtractor;
use ArchUnitPHP\Common\Extraction\ResolutionStatus;
use ArchUnitPHP\Common\Extraction\SymbolReference;
use ArchUnitPHP\Common\Extraction\SymbolResolver;
use ArchUnitPHP\Common\FluentApi\CheckOptions;
use ArchUnitPHP\Common\Projection\ImportKind;
use ArchUnitPHP\Files\Assertion\ExternalDependencyViolation;
use ArchUnitPHP\Files\Assertion\FileDependencyViolation;
use PHPUnit\Framework\TestCase;

final class NamespacePrefixTest extends TestCase
{
    public function testStrictRulesRetainOnlyTheConcreteLocalAndInstalledDependencies(): void
    {
        $scope = new AnalysisOptions(sourceRoots: ['prefix', 'src/Local.php']);
        $files = ArchUnit::files(dirname(__DIR__, 3) . '/Fixtures/Targets', $scope)->inFile('prefix/Consumer.php');
        $local = $files->shouldNot()->dependOnFiles()->inFile('src/Local.php');
        $external = $files->shouldNot()->dependOnExternalModules()->matching('example/library');
        foreach ([false, false, true] as $refresh) {
            $options = new CheckOptions(clearGraphCache: $refresh);
            $internal = $local->check($options);
            self::assertCount(1, $internal);
            self::assertInstanceOf(FileDependencyViolation::class, $internal[0]);
            self::assertSame('src/Local.php', $internal[0]->dependency->targetLabel);
            self::assertSame(12, $internal[0]->location?->line);
            $violations = $external->check($options);
            self::assertCount(1, $violations);
            self::assertInstanceOf(ExternalDependencyViolation::class, $violations[0]);
            self::assertSame('example/library', $violations[0]->dependency->target);
            self::assertSame([ImportKind::Instantiation], $violations[0]->dependency->importKinds);
            self::assertSame(13, $violations[0]->location?->line);
        }
        self::assertSame([], $files->should()->dependOnFiles()->inFile('src/Local.php')->check());
        self::assertSame([], $files->should()->dependOnExternalModules()->matching('example/library')->check());
    }

    public function testAliasTrackingIsLocalToOneNamespaceBlockAndOneImportKind(): void
    {
        $facts = (new AstExtractor())->extract('Names.php', <<<'PHP'
            <?php
            namespace A {
                use Lib\{Space as X, MixedUse, Other, function helper as X, const FLAG as X};
                X();
                echo X;
                x\go();
                echo X\VALUE;
                new MixedUse\Item();
                new MixedUse();
                new Other();
                new Other\Item();
            }
            namespace A {
                use Elsewhere\Unused as X;
                new \X\FullyQualified();
                new namespace\X\Relative();
            }
            PHP);
        self::assertSame([
            'class-import:Lib\MixedUse', 'class-import:Lib\Other', 'function-import:Lib\helper',
            'constant-import:Lib\FLAG', 'class-import:Elsewhere\Unused',
        ], array_values(array_map(
            static fn (SymbolReference $ref): string => $ref->importKind->value . ':' . $ref->name,
            array_filter(
                $facts->references,
                static fn (SymbolReference $ref): bool => str_ends_with($ref->importKind->value, '-import'),
            ),
        )));
        self::assertContains('Lib\Space\go', array_column($facts->references, 'name'));
        self::assertContains('Lib\Space\VALUE', array_column($facts->references, 'name'));
    }

    public function testMissingAndAmbiguousChildrenRemainUnresolved(): void
    {
        $extractor = new AstExtractor();
        $facts = $extractor->extract('App.php', '<?php use Vendor\Lib; new Lib\Missing(); new Lib\Thing();');
        $resolver = new SymbolResolver([
            $extractor->extract('A.php', '<?php namespace Vendor\Lib; class Thing {}'),
            $extractor->extract('B.php', '<?php namespace Vendor\Lib; class Thing {}'),
        ]);
        self::assertCount(2, $facts->references);
        self::assertSame(ResolutionStatus::Unresolved, $resolver->resolve($facts->references[0])->status);
        self::assertSame(ResolutionStatus::Ambiguous, $resolver->resolve($facts->references[1])->status);
    }
}
