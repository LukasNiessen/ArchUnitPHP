<?php

declare(strict_types=1);

namespace ArchUnitPHP\Common\Extraction;

use ArchUnitPHP\Common\Error\SourceError;
use ArchUnitPHP\Common\Matching\Matcher;
use ArchUnitPHP\Common\Source\AutoloadPaths;
use ArchUnitPHP\Common\Source\ComposerManifest;
use ArchUnitPHP\Common\Source\ComposerPath;

/** @internal */
final class ComposerAutoloadIndex
{
    /** @var list<string> */
    public readonly array $files;

    /** @var array<string, list<string>> */
    private array $psr4 = [];

    /** @var array<string, list<string>> */
    private array $psr0 = [];

    /** @var array<string, array<string, list<string>>> Folded type name to path to declared spellings. */
    private array $classmap = [];

    /** @var array<string, array<string, list<string>>> Analyzed path to folded type name to declared spellings. */
    private array $typesByFile = [];

    /** @var array<string, list<string>> */
    private array $foldedPaths = [];
    private readonly string $rootPrefix;

    /** @param array<string, FileFacts> $factsByFile */
    public function __construct(
        ComposerManifest $manifest,
        array $factsByFile,
        bool $includeDev = true,
        string $rootPrefix = '',
    ) {
        $this->rootPrefix = ComposerPath::configured($rootPrefix);
        $sections = $includeDev ? [$manifest->autoload, $manifest->autoloadDev] : [$manifest->autoload];
        $this->psr4 = $this->prefixes($sections, true);
        $this->psr0 = $this->prefixes($sections, false);

        $files = [];
        $classmap = [];
        $excluded = [];
        foreach ($sections as $section) {
            foreach ($section->files as $path) {
                $files[] = $this->configured($path);
            }
            foreach ($section->classmap as $path) {
                $classmap[] = ComposerPath::treeMatcher($this->configured($path));
            }
            foreach ($section->excludeFromClassmap as $path) {
                $excluded[] = ComposerPath::treeMatcher($this->configured(ltrim($path, '/')));
            }
        }

        $this->files = array_values(array_unique($files));
        $this->index($factsByFile, $classmap, $excluded);
    }

    public function lookup(string $className): AutoloadLookup
    {
        $name = ltrim($className, '\\');
        $folded = strtolower($name);
        if (isset($this->classmap[$folded])) {
            return $this->classmapLookup($name, $this->classmap[$folded]);
        }

        return $this->psrLookup($name, $folded);
    }

    /**
     * @param array<string, FileFacts> $factsByFile
     * @param list<Matcher> $classmap
     * @param list<Matcher> $excluded
     */
    private function index(array $factsByFile, array $classmap, array $excluded): void
    {
        foreach ($factsByFile as $path => $facts) {
            $this->foldedPaths[strtolower($path)][] = $path;
            $mapped = $this->matches($classmap, $path) && !$this->matches($excluded, $path);

            foreach ($facts->declarations as $declaration) {
                if (!$declaration->kind->isType()) {
                    continue;
                }

                $key = strtolower($declaration->name);
                $this->typesByFile[$path][$key][] = $declaration->name;
                if ($mapped) {
                    $this->classmap[$key][$path][] = $declaration->name;
                }
            }
        }
    }

    /** @param list<Matcher> $matchers */
    private function matches(array $matchers, string $path): bool
    {
        foreach ($matchers as $matcher) {
            if ($matcher->matches($path)) {
                return true;
            }
        }

        return false;
    }

    /** @param array<string, list<string>> $paths */
    private function classmapLookup(string $name, array $paths): AutoloadLookup
    {
        if (count($paths) > 1) {
            return $this->result(AutoloadStatus::Ambiguous, array_keys($paths));
        }

        $path = array_key_first($paths);
        if ($path === null) {
            return new AutoloadLookup(AutoloadStatus::Unconfigured);
        }

        $status = in_array($name, $paths[$path], true) ? AutoloadStatus::Found : AutoloadStatus::CaseMismatch;

        return new AutoloadLookup($status, [$path]);
    }

    private function psrLookup(string $name, string $folded): AutoloadLookup
    {
        $expected = [];
        $caseMismatch = [];
        foreach ([$this->psr4, $this->psr0] as $mode => $prefixes) {
            $byLength = [];
            foreach ($prefixes as $prefix => $roots) {
                if (str_starts_with($folded, strtolower($prefix))) {
                    $byLength[strlen($prefix)][$prefix] = $roots;
                }
            }

            krsort($byLength, SORT_NUMERIC);
            foreach ($byLength as $matchingPrefixes) {
                $hits = [];
                foreach ($matchingPrefixes as $prefix => $roots) {
                    $suffix = $mode === 0
                        ? str_replace('\\', '/', substr($name, strlen($prefix)))
                        : self::psr0Path($name);
                    foreach ($roots as $root) {
                        $path = ($root === '' ? '' : $root . '/') . $suffix . '.php';
                        $expected[] = $path;
                        foreach ($this->foldedPaths[strtolower($path)] ?? [] as $actual) {
                            $types = $this->typesByFile[$actual][$folded] ?? [];
                            if ($types === []) {
                                continue;
                            }

                            if ($path === $actual && str_starts_with($name, $prefix) && in_array($name, $types, true)) {
                                $hits[] = $actual;
                            } else {
                                $caseMismatch[] = $actual;
                            }
                        }
                    }
                }

                if ($hits !== []) {
                    $status = count(array_unique($hits)) === 1 ? AutoloadStatus::Found : AutoloadStatus::Ambiguous;

                    return $this->result($status, $hits);
                }
            }
        }

        if ($caseMismatch !== []) {
            return $this->result(AutoloadStatus::CaseMismatch, $caseMismatch);
        }

        return $this->result($expected === [] ? AutoloadStatus::Unconfigured : AutoloadStatus::Missing, $expected);
    }

    /**
     * @param list<AutoloadPaths> $sections
     * @return array<string, list<string>>
     */
    private function prefixes(array $sections, bool $psr4): array
    {
        $prefixes = [];
        foreach ($sections as $section) {
            foreach ($psr4 ? $section->psr4 : $section->psr0 as $prefix => $roots) {
                if ($psr4 && $prefix !== '' && !str_ends_with($prefix, '\\')) {
                    throw new SourceError('A PSR-4 prefix must end with a namespace separator.', 'composer.json');
                }

                foreach ($roots as $root) {
                    $prefixes[$prefix][] = $this->configured($root);
                }
            }
        }

        return $prefixes;
    }

    private function configured(string $path): string
    {
        $relative = ComposerPath::configured($path);

        return $this->rootPrefix === '' ? $relative
            : ($relative === '' ? $this->rootPrefix : $this->rootPrefix . '/' . $relative);
    }

    private static function psr0Path(string $name): string
    {
        $separator = strrpos($name, '\\');
        $base = $separator === false ? '' : str_replace('\\', '/', substr($name, 0, $separator + 1));
        $simple = $separator === false ? $name : substr($name, $separator + 1);

        return $base . str_replace('_', '/', $simple);
    }

    /** @param list<string> $paths */
    private function result(AutoloadStatus $status, array $paths): AutoloadLookup
    {
        $paths = array_values(array_unique($paths));
        sort($paths, SORT_STRING);

        return new AutoloadLookup($status, $paths);
    }
}
