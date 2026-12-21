<?php

declare(strict_types=1);

namespace ArchUnitPHP\Tests\Integration\Documentation;

use ArchUnitPHP\Tools\Documentation\SiteBuilder;
use PHPUnit\Framework\TestCase;
use RecursiveDirectoryIterator;
use RecursiveIteratorIterator;
use SplFileInfo;

final class SiteBuilderTest extends TestCase
{
    public function testPreviewAndVersionPagesBuildDeterministicallyWithRealPublicApi(): void
    {
        $temporary = tempnam(sys_get_temp_dir(), 'archunitphp-site');
        self::assertIsString($temporary);
        unlink($temporary);
        mkdir($temporary);
        $root = str_replace('\\', '/', dirname(__DIR__, 3));
        $tag = 'v0.1.0-beta.1';
        try {
            (new SiteBuilder($root, $temporary . '/versions/' . $tag, $tag))->build();
            $preview = new SiteBuilder($root, $temporary, 'preview', [$tag]);
            $preview->build();
            $first = $this->hashes($temporary);
            $preview->build();
            self::assertSame($first, $this->hashes($temporary));
            self::assertStringContainsString('Development preview', $this->read($temporary . '/index.html'));
            self::assertStringContainsString('href="files.html"', $this->read($temporary . '/index.html'));
            self::assertStringContainsString('versions/' . $tag . '/index.html', $this->read(
                $temporary . '/versions.html',
            ));
            self::assertStringContainsString($tag, $this->read($temporary . '/versions/' . $tag . '/index.html'));
            $reference = $this->read($temporary . '/api.html');
            self::assertStringContainsString('id="ArchUnitPHP-ArchUnit"', $reference);
            self::assertStringContainsString('function because(string $rationale)', $reference);
            self::assertStringNotContainsString('id="ArchUnitPHP-Common-Extraction-ProjectAnalyzer"', $reference);
            self::assertFileExists($temporary . '/style.css');
        } finally {
            $files = new RecursiveIteratorIterator(
                new RecursiveDirectoryIterator($temporary, RecursiveDirectoryIterator::SKIP_DOTS),
                RecursiveIteratorIterator::CHILD_FIRST,
            );
            foreach ($files as $file) {
                self::assertInstanceOf(SplFileInfo::class, $file);
                if ($file->isDir()) {
                    rmdir($file->getPathname());
                } else {
                    unlink($file->getPathname());
                }
            }
            rmdir($temporary);
        }
    }

    /** @return array<string, string> */
    private function hashes(string $directory): array
    {
        $hashes = [];
        foreach (glob($directory . '/*.html') ?: [] as $file) {
            $hashes[basename($file)] = hash('sha256', $this->read($file));
        }
        ksort($hashes, SORT_STRING);

        return $hashes;
    }

    private function read(string $path): string
    {
        $content = file_get_contents($path);
        self::assertIsString($content);

        return $content;
    }
}
