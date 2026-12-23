<?php

declare(strict_types=1);

namespace ArchUnitPHP\Tests\Integration\Documentation;

use ArchUnitPHP\Graph\GraphSnapshot;
use PhpParser\ParserFactory;
use PHPUnit\Framework\TestCase;

final class ReadmeTest extends TestCase
{
    public function testEveryPhpExampleCompiles(): void
    {
        $parser = (new ParserFactory())->createForNewestSupportedVersion();
        foreach (self::examples() as $example) {
            $source = "<?php\n" . $example;
            self::assertNotEmpty(token_get_all($source, TOKEN_PARSE));
            self::assertNotEmpty($parser->parse($source));
        }
    }

    public function testGettingStartedExamplesRunAgainstASeparateComposerProject(): void
    {
        $temporary = tempnam(sys_get_temp_dir(), 'archunitphp-readme');
        self::assertIsString($temporary);
        unlink($temporary);
        mkdir($temporary);
        $cwd = getcwd();
        self::assertIsString($cwd);
        $directories = ['src', 'src/Api', 'src/Domain', 'src/Infrastructure'];
        $sources = [
            'composer.json' => '{"name":"example/app","autoload":{"psr-4":{"App\\\\":"src/"}}}',
            'src/Domain/Service.php' => '<?php namespace App\Domain; class Service {}',
            'src/Api/Handler.php' => '<?php namespace App\Api; class Handler { '
                . 'function get(): \App\Domain\Service {} }',
            'src/Infrastructure/Repository.php' => '<?php namespace App\Infrastructure; class Repository {}',
        ];
        try {
            foreach ($directories as $directory) {
                mkdir($temporary . '/' . $directory);
            }
            foreach ($sources as $path => $source) {
                file_put_contents($temporary . '/' . $path, $source);
            }
            self::assertTrue(chdir($temporary));
            foreach (array_slice(self::examples(), 0, 5) as $example) {
                file_put_contents($temporary . '/example.php', "<?php\n" . $example);
                require $temporary . '/example.php';
            }
            self::assertFileExists($temporary . '/dependencies.html');
            self::assertFileExists($temporary . '/architecture.html');
            self::assertStringContainsString('Architecture checks', (string) file_get_contents(
                $temporary . '/architecture.html',
            ));
        } finally {
            chdir($cwd);
            foreach ([...array_keys($sources), 'example.php', 'dependencies.html', 'architecture.html'] as $path) {
                if (is_file($temporary . '/' . $path)) {
                    unlink($temporary . '/' . $path);
                }
            }
            foreach (array_reverse($directories) as $directory) {
                rmdir($temporary . '/' . $directory);
            }
            rmdir($temporary);
        }
    }

    public function testProductionOnlyExampleRunsFromADistributionWithoutTests(): void
    {
        $examples = array_values(array_filter(
            self::examples(),
            static fn (string $code): bool => str_contains($code, 'new AnalysisOptions(includeDev: false)'),
        ));
        self::assertCount(1, $examples);
        $file = tempnam(sys_get_temp_dir(), 'archive-example');
        self::assertIsString($file);
        $cwd = getcwd();
        self::assertIsString($cwd);
        try {
            self::assertTrue(chdir(dirname(__DIR__, 2) . '/Fixtures/Distribution/package'));
            file_put_contents($file, "<?php\n" . $examples[0] . "\nreturn \$graph;");
            $graph = require $file;
            self::assertInstanceOf(GraphSnapshot::class, $graph);
            self::assertSame(['src/Widget.php'], array_column($graph->nodes, 'label'));
        } finally {
            chdir($cwd);
            unlink($file);
        }
    }

    /** @return list<string> */
    private static function examples(): array
    {
        $readme = file_get_contents(dirname(__DIR__, 3) . '/README.md');
        self::assertIsString($readme);
        $count = preg_match_all('/^```php\R(.*?)^```[ \t\r]*$/ms', $readme, $matches);
        self::assertSame(substr_count($readme, '```php'), $count);
        self::assertGreaterThanOrEqual(8, $count);

        return $matches[1];
    }
}
