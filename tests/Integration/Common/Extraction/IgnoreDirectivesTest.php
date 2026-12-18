<?php

declare(strict_types=1);

namespace ArchUnitPHP\Tests\Integration\Common\Extraction;

use ArchUnitPHP\Common\Error\AnalysisDiagnostic;
use ArchUnitPHP\Common\Error\DiagnosticCode;
use ArchUnitPHP\Common\Extraction\AstExtractor;
use ArchUnitPHP\Common\Extraction\SuppressedReference;
use ArchUnitPHP\Common\Extraction\SymbolReference;
use PHPUnit\Framework\TestCase;

final class IgnoreDirectivesTest extends TestCase
{
    public function testSuppressesOnlyOneMatchingReferenceAndAuditsTheComment(): void
    {
        $source = file_get_contents(dirname(__DIR__, 3) . '/Fixtures/Syntax/Ignore.php.txt');
        self::assertIsString($source);
        $facts = (new AstExtractor())->extract('src/Ignore.php', $source);

        self::assertSame([
            'class-import Vendor\\Keep',
            'attribute Vendor\\Drop',
            'instantiation Vendor\\Keep',
            'instantiation Vendor\\Keep',
            'instantiation Vendor\\Keep',
            'instantiation Vendor\\Keep',
        ], array_map(
            static fn (SymbolReference $r): string => $r->importKind->value . ' ' . $r->name,
            $facts->references,
        ));
        self::assertSame([], $facts->includes);
        self::assertSame([
            ['class-import', 'Vendor\\Drop', 3],
            ['attribute', 'Vendor\\Keep', 4],
            ['instantiation', 'Vendor\\Drop', 7],
            ['require', '/src/helpers.php', 8],
        ], array_map(
            static fn (SuppressedReference $r): array => [$r->kind->value, $r->target, $r->location->line],
            $facts->suppressed,
        ));
        self::assertSame([
            DiagnosticCode::AmbiguousIgnoreDirective,
            DiagnosticCode::InvalidIgnoreDirective,
            DiagnosticCode::OrphanIgnoreDirective,
        ], array_map(static fn (AnalysisDiagnostic $item): DiagnosticCode => $item->code, $facts->diagnostics));
    }
}
