<?php

declare(strict_types=1);

namespace ArchUnitPHP\Common\Source;

use ArchUnitPHP\Common\Error\AnalysisDiagnostic;
use ArchUnitPHP\Common\Error\DiagnosticCode;
use ArchUnitPHP\Common\Error\SourceError;
use ArchUnitPHP\Common\Error\UserError;
use ArchUnitPHP\Common\Matching\Pattern;
use ArchUnitPHP\Common\Projection\ImportKind;

/** @internal Ordered discovery rules, evaluated against workspace-relative files. */
final readonly class ArchIgnore
{
    /**
     * @param list<array{base: string, pattern: Pattern, exclude: bool}> $rules
     * @param list<AnalysisDiagnostic> $diagnostics
     * @param array<string, string|null> $fingerprints
     */
    public function __construct(
        private array $rules = [],
        public array $diagnostics = [],
        public array $fingerprints = [],
    ) {
    }

    public static function read(string $root, string $base = ''): self
    {
        $absolute = $root . '/.archignore';
        $path = $base === '' ? '.archignore' : $base . '/.archignore';
        if (is_link($absolute)) {
            throw new SourceError('An ignore file cannot be a symbolic link.', $path);
        }
        if (!file_exists($absolute)) {
            return new self(fingerprints: [$path => null]);
        }
        $contents = is_file($absolute) ? @file_get_contents($absolute) : false;
        if ($contents === false) {
            throw new SourceError('Cannot read the project ignore file.', $path);
        }

        $text = str_starts_with($contents, "\xEF\xBB\xBF") ? substr($contents, 3) : $contents;
        $rules = [];
        $diagnostics = [];
        foreach (explode("\n", $text) as $index => $line) {
            $line = trim($line, " \t\r");
            if ($line === '' || str_starts_with($line, '#')) {
                continue;
            }
            $exclude = !str_starts_with($line, '!');
            $glob = $exclude ? $line : substr($line, 1);
            $directory = str_ends_with($glob, '/') || str_ends_with($glob, '\\');
            $normalized = ComposerPath::normalize($glob);
            try {
                if ($normalized === null || $normalized === '') {
                    throw new UserError('Expected a relative glob.');
                }
                $pattern = Pattern::glob($normalized . ($directory ? '/**' : ''));
            } catch (UserError) {
                $diagnostics[] = new AnalysisDiagnostic(
                    DiagnosticCode::InvalidArchignorePattern,
                    new SourceLocation($path, $index + 1),
                    ImportKind::IgnoreDirective,
                    'Expected a non-empty UTF-8 glob relative to the owning project or package.',
                );
                continue;
            }
            $rules[] = [
                'base' => $base,
                'pattern' => $pattern,
                'exclude' => $exclude,
            ];
        }

        return new self($rules, $diagnostics, [$path => hash('sha256', $contents)]);
    }

    public function followedBy(self $other): self
    {
        return new self(
            [...$this->rules, ...$other->rules],
            [...$this->diagnostics, ...$other->diagnostics],
            $this->fingerprints + $other->fingerprints,
        );
    }

    public function ignores(string $path): bool
    {
        $ignored = false;
        foreach ($this->rules as $rule) {
            $base = $rule['base'];
            if ($base !== '' && !str_starts_with($path, $base . '/')) {
                continue;
            }
            $local = $base === '' ? $path : substr($path, strlen($base) + 1);
            if ($rule['pattern']->matches($local)) {
                $ignored = $rule['exclude'];
            }
        }

        return $ignored;
    }
}
