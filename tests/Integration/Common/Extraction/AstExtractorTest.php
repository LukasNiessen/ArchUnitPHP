<?php

declare(strict_types=1);

namespace ArchUnitPHP\Tests\Integration\Common\Extraction;

use ArchUnitPHP\Common\Error\SourceError;
use ArchUnitPHP\Common\Extraction\AstExtractor;
use ArchUnitPHP\Common\Extraction\DeclarationKind;
use ArchUnitPHP\Common\Extraction\SymbolDeclaration;
use ArchUnitPHP\Common\Extraction\SymbolKind;
use ArchUnitPHP\Common\Extraction\SymbolReference;
use ArchUnitPHP\Common\Projection\ImportKind;
use PHPUnit\Framework\TestCase;

final class AstExtractorTest extends TestCase
{
    public function testExtractsDeclarationsAndTypedEvidenceFromARealPhpFile(): void
    {
        $source = file_get_contents(dirname(__DIR__, 3) . '/Fixtures/Syntax/Code.php.txt');
        self::assertIsString($source);
        $facts = (new AstExtractor())->extract('src\\Code.php', $source);

        $names = [];
        foreach ($facts->declarations as $declaration) {
            $names[$declaration->name] = $declaration->kind;
        }

        self::assertSame([
            'Fixture\\Domain\\FEATURE_FLAG' => DeclarationKind::Constant,
            'Fixture\\Domain\\Service' => DeclarationKind::ClassType,
            'Fixture\\Domain\\Service::REVISION' => DeclarationKind::ClassConstant,
            'Fixture\\Domain\\ChildContract' => DeclarationKind::InterfaceType,
            'Fixture\\Domain\\LocalTrait' => DeclarationKind::TraitType,
            'Fixture\\Domain\\Flag' => DeclarationKind::EnumType,
            'Fixture\\Domain\\helper' => DeclarationKind::Function,
        ], $names);

        $references = [];
        foreach ($facts->references as $reference) {
            $references[$reference->importKind->value . ':' . $reference->name] = $reference;
        }

        self::assertArrayHasKey('class-import:Vendor\\Clock', $references);
        self::assertArrayHasKey('function-import:Vendor\\now', $references);
        self::assertArrayHasKey('constant-import:Vendor\\VERSION', $references);
        self::assertArrayHasKey('inheritance:Vendor\\Base', $references);
        self::assertArrayHasKey('inheritance:Vendor\\Contract', $references);
        self::assertArrayHasKey('implementation:Vendor\\Contract', $references);
        self::assertArrayHasKey('trait-use:Vendor\\Helper', $references);
        self::assertArrayHasKey('attribute:Vendor\\Meta', $references);
        self::assertArrayHasKey('type-reference:Countable', $references);
        self::assertArrayHasKey('type-reference:Vendor\\Clock', $references);
        self::assertArrayHasKey('type-reference:Fixture\\Domain\\Flag', $references);
        self::assertArrayHasKey('constant-reference:Vendor\\VERSION', $references);
        self::assertArrayHasKey('static-reference:Vendor\\Clock', $references);
        self::assertArrayHasKey('static-reference:Fixture\\Domain\\Flag', $references);

        $instantiation = $references['instantiation:Vendor\\Clock'];
        self::assertSame(ImportKind::Instantiation, $instantiation->importKind);
        self::assertSame('Fixture\\Domain\\Service', $instantiation->sourceType);
        self::assertSame(
            ['path' => 'src/Code.php', 'line' => 23, 'column' => null],
            $instantiation->location->jsonSerialize(),
        );

        $unqualified = $references['function-call:Fixture\\Domain\\report'];
        self::assertSame(SymbolKind::Function, $unqualified->kind);
        self::assertSame('report', $unqualified->fallbackName);
        self::assertSame('FEATURE_FLAG', $references['constant-reference:Fixture\\Domain\\FEATURE_FLAG']->fallbackName);
        self::assertNull($references['function-call:Vendor\\now']->fallbackName);
    }

    public function testKeepsIndependentFactsAcrossRepeatedParses(): void
    {
        $extractor = new AstExtractor();
        $one = $extractor->extract('One.php', '<?php namespace One; use Vendor\Thing; class Item extends Thing {}');
        $two = $extractor->extract('Two.php', '<?php namespace Two; class Item extends Thing {}');

        self::assertSame(
            ['One\\Item'],
            array_map(static fn (SymbolDeclaration $d): string => $d->name, $one->declarations),
        );
        self::assertSame(
            ['Two\\Thing'],
            array_map(static fn (SymbolReference $r): string => $r->name, $two->references),
        );
    }

    public function testSyntaxErrorsPreserveAProjectRelativePathAndLine(): void
    {
        $source = file_get_contents(dirname(__DIR__, 3) . '/Fixtures/Syntax/Malformed.txt');
        self::assertIsString($source);

        try {
            (new AstExtractor())->extract('src/Broken.php', $source);
            self::fail('Malformed PHP must not produce an empty set of facts.');
        } catch (SourceError $error) {
            self::assertSame('src/Broken.php', $error->sourcePath);
            self::assertSame(7, $error->sourceLine);
        }
    }
}
