<?php

declare(strict_types=1);

namespace ArchUnitPHP\Tests\Unit\Slices;

use ArchUnitPHP\Common\Error\UserError;
use ArchUnitPHP\Slices\SliceMapping;
use ArchUnitPHP\Slices\SliceSource;
use PHPUnit\Framework\TestCase;

final class SliceMappingTest extends TestCase
{
    public function testFolderAndNamespaceMappingsRespectWholeSegmentsAndDepth(): void
    {
        $folders = SliceMapping::byFolder('src/Modules', 2);
        self::assertSame('Orders/Queries', $folders->label('src/Modules/Orders/Queries/Read.php'));
        self::assertSame('Orders', $folders->label('src/Modules/Orders/Order.php'));
        self::assertSame('.', $folders->label('src/Modules/Bootstrap.php'));
        self::assertNull($folders->label('src/ModulesOther/Order.php'));
        $namespaces = SliceMapping::byNamespace('App\\Modules', 2);
        self::assertSame('Orders/Queries', $namespaces->label('app\\modules\\Orders\\Queries\\Read'));
        self::assertSame('.', $namespaces->label('App\\Modules'));
        self::assertNull($namespaces->label('<global>'));
        self::assertSame('<global>', SliceMapping::byNamespace()->label('<global>'));
    }

    public function testRegexCapturesCanAddressFilesOrNamespaces(): void
    {
        $files = SliceMapping::byRegex('~^src/(?<module>[^/]+)/~', 'module');
        self::assertSame('Orders', $files->label('src/Orders/Order.php'));
        self::assertSame('0', $files->label('src/0/Zero.php'));
        self::assertNull($files->label('tests/Thing.php'));
        $namespaces = SliceMapping::byRegex('~^App/([^/]+)~', source: SliceSource::NamespaceName);
        self::assertSame('Domain', $namespaces->label('App\\Domain\\Nested'));
    }

    public function testARegexMatchWithoutRequestedCaptureIsAnError(): void
    {
        $map = SliceMapping::byRegex('~file~');
        $this->expectException(UserError::class);
        $map->label('file.php');
    }

    public function testInvalidRegexIsRejectedAtConstruction(): void
    {
        $this->expectException(UserError::class);
        SliceMapping::byRegex('~[~');
    }
}
