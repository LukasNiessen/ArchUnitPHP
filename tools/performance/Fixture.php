<?php

declare(strict_types=1);

namespace ArchUnitPHP\Tools\Performance;

use RuntimeException;

final class Fixture
{
    public const SIZES = ['small' => 10, 'medium' => 100, 'large' => 500];
    private const TYPES = ['Domain' => 'Entity', 'Application' => 'Service', 'Infrastructure' => 'Repository'];

    public readonly string $root;
    /** @var list<string> */
    private array $files = [];
    /** @var list<string> */
    private array $directories = [];

    public function __construct()
    {
        $this->root = sys_get_temp_dir() . '/archunitphp-bench-' . bin2hex(random_bytes(12));
        if (!mkdir($this->root)) {
            throw new RuntimeException('Cannot create a benchmark project.');
        }
    }

    public function generate(int $groups): void
    {
        foreach (['src', 'legacy', 'src/Domain', 'src/Application', 'src/Infrastructure'] as $directory) {
            $path = $this->root . '/' . $directory;
            if (!mkdir($path)) {
                throw new RuntimeException('Cannot create a benchmark directory.');
            }
            $this->directories[] = $path;
        }
        $this->write('composer.json', $this->template('composer.json'));
        $this->write('bootstrap.php', $this->template('bootstrap.php'));
        $this->write('legacy/Record.php', $this->template('Record.php'));
        foreach (self::TYPES as $directory => $type) {
            $template = $this->template($type . '.php.tpl');
            for ($index = 0; $index < $groups; $index++) {
                $path = 'src/' . $directory . '/' . $type . $index . '.php';
                $this->write($path, str_replace('{{index}}', (string) $index, $template));
            }
        }
    }

    public function close(): void
    {
        foreach ($this->files as $file) {
            unlink($file);
        }
        foreach (array_reverse($this->directories) as $directory) {
            rmdir($directory);
        }
        rmdir($this->root);
    }

    private function template(string $name): string
    {
        $contents = file_get_contents(dirname(__DIR__, 2) . '/tests/Fixtures/Performance/' . $name);
        if ($contents === false) {
            throw new RuntimeException('Cannot read ' . $name);
        }

        return str_replace("\r\n", "\n", $contents);
    }

    private function write(string $path, string $contents): void
    {
        $file = $this->root . '/' . $path;
        $bytes = file_put_contents($file, $contents);
        if (is_file($file)) {
            $this->files[] = $file;
        }
        if ($bytes !== strlen($contents)) {
            throw new RuntimeException('Cannot write benchmark source ' . $path);
        }
    }
}
