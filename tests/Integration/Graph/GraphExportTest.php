<?php

declare(strict_types=1);

namespace ArchUnitPHP\Tests\Integration\Graph;

use ArchUnitPHP\ArchUnit;
use ArchUnitPHP\Graph\GraphFormat;
use PHPUnit\Framework\TestCase;

final class GraphExportTest extends TestCase
{
    public function testLazyProjectExportsHaveTheSameContentsAsSnapshotRenders(): void
    {
        $query = ArchUnit::graph(dirname(__DIR__, 2) . '/Fixtures/Layers')->collapseToFolders();
        $snapshot = $query->snapshot();
        $temporary = tempnam(sys_get_temp_dir(), 'archunitphp');
        self::assertIsString($temporary);
        try {
            foreach (GraphFormat::cases() as $format) {
                $query->export($format, $temporary);
                self::assertStringEqualsFile($temporary, $snapshot->render($format));
                self::assertSame($snapshot->render($format), $query->render($format));
            }
        } finally {
            unlink($temporary);
        }
    }
}
