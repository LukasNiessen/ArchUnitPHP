<?php

declare(strict_types=1);

namespace ArchUnitPHP\Common\Extraction;

use ArchUnitPHP\Common\Error\SourceError;
use ArchUnitPHP\Common\Source\ComposerPath;
use ArchUnitPHP\Common\Source\ProjectSource;
use ArchUnitPHP\Common\Source\SourcePackage;

/** @internal Resolves each source package's own declarations and declared local dependencies. */
final readonly class WorkspaceSymbolResolver implements SymbolLookup
{
    /** @var array<string, SymbolResolver> */
    private array $own;
    /** @var array<string, SymbolResolver> */
    private array $exported;
    /** @var array<string, ComposerAutoloadIndex> */
    private array $autoloads;
    /** @var array<string, list<string>> */
    private array $visible;

    /** @param array<string, FileFacts> $factsByFile */
    public function __construct(private ProjectSource $source, array $factsByFile, bool $includeDev)
    {
        $byName = [];
        $own = [];
        $exported = [];
        $autoloads = [];
        foreach ($source->packages as $package) {
            $key = strtolower($package->name);
            $byName[$key] = $package;
            $facts = array_intersect_key($factsByFile, $package->files);
            $own[$key] = new SymbolResolver($facts, new ComposerAutoloadIndex(
                $package->manifest,
                $facts,
                $includeDev,
                $package->relativeRoot,
            ));
            $production = self::productionFacts($package, $facts);
            $autoload = new ComposerAutoloadIndex($package->manifest, $production, false, $package->relativeRoot);
            $exported[$key] = new SymbolResolver($production, $autoload);
            $autoloads[$key] = $autoload;
        }
        $visible = [];
        foreach ($byName as $key => $package) {
            $visible[$key] = self::dependencies($package, $byName, $includeDev);
        }
        $this->own = $own;
        $this->exported = $exported;
        $this->autoloads = $autoloads;
        $this->visible = $visible;
    }

    public function resolve(SymbolReference $reference): SymbolResolution
    {
        $package = $this->source->packageForFile($reference->location->path);
        if ($package === null) {
            return new SymbolResolution($reference, ResolutionStatus::Unresolved);
        }
        $key = strtolower($package->name);
        $exact = $this->lookup($key, $reference, $reference->name);
        if ($exact->status !== ResolutionStatus::Unresolved || $reference->fallbackName === null) {
            return $exact;
        }

        return $this->lookup($key, $reference, $reference->fallbackName);
    }

    public function duplicateDeclarations(): array
    {
        $duplicates = [];
        foreach ($this->own as $resolver) {
            array_push($duplicates, ...$resolver->duplicateDeclarations());
        }

        return $duplicates;
    }

    private function lookup(string $package, SymbolReference $reference, string $name): SymbolResolution
    {
        $exact = new SymbolReference(
            $reference->kind,
            $reference->importKind,
            $name,
            $reference->location,
            sourceType: $reference->sourceType,
            sourceNamespace: $reference->sourceNamespace,
        );
        $local = $this->own[$package]->resolve($exact);
        if ($local->status !== ResolutionStatus::Unresolved) {
            return self::forReference($reference, $local);
        }

        $matches = [];
        foreach ($this->visible[$package] as $dependency) {
            $candidate = $this->exported[$dependency]->resolve($exact);
            if ($candidate->status === ResolutionStatus::Unresolved) {
                continue;
            }
            if ($candidate->status === ResolutionStatus::Resolved && !$this->isAutoloaded($dependency, $candidate)) {
                continue;
            }
            $matches[] = $candidate;
        }
        if ($matches === []) {
            return self::forReference($reference, $local);
        }
        if (count($matches) === 1) {
            return self::forReference($reference, $matches[0]);
        }
        $declarations = [];
        foreach ($matches as $match) {
            array_push($declarations, ...$match->candidates);
        }

        return new SymbolResolution($reference, ResolutionStatus::Ambiguous, $declarations);
    }

    private function isAutoloaded(string $package, SymbolResolution $resolution): bool
    {
        $target = $resolution->target();
        if ($target === null) {
            return false;
        }

        return ($resolution->reference->kind === SymbolKind::Type
                && $resolution->autoload?->status === AutoloadStatus::Found)
            || in_array($target->location->path, $this->autoloads[$package]->files, true);
    }

    private static function forReference(SymbolReference $reference, SymbolResolution $resolution): SymbolResolution
    {
        return new SymbolResolution($reference, $resolution->status, $resolution->candidates, $resolution->autoload);
    }

    /**
     * @param array<string, FileFacts> $facts
     * @return array<string, FileFacts>
     */
    private static function productionFacts(SourcePackage $package, array $facts): array
    {
        $prefix = $package->relativeRoot === '' ? '' : $package->relativeRoot . '/';
        $paths = [];
        foreach ($package->manifest->autoload->roots() as $root) {
            $paths[] = ComposerPath::treeMatcher(rtrim($prefix . ComposerPath::configured($root), '/'));
        }
        $files = array_map(
            static fn (string $file): string => $prefix . ComposerPath::configured($file),
            $package->manifest->autoload->files,
        );
        $selected = [];
        foreach ($facts as $path => $file) {
            foreach ($paths as $matcher) {
                if (!$matcher->matches($path)) {
                    continue;
                }
                $declarations = in_array($path, $files, true) ? $file->declarations : array_values(array_filter(
                    $file->declarations,
                    static fn (SymbolDeclaration $declaration): bool => $declaration->kind->isType(),
                ));
                $selected[$path] = new FileFacts($declarations, []);
                break;
            }
        }

        return $selected;
    }

    /**
     * @param array<string, SourcePackage> $packages
     * @return list<string>
     */
    private static function dependencies(SourcePackage $source, array $packages, bool $includeDev): array
    {
        $seen = [strtolower($source->name) => true];
        $queue = self::requires($source, $includeDev);
        $dependencies = [];
        for ($position = 0; $position < count($queue); $position++) {
            $name = $queue[$position];
            if (isset($seen[$name]) || !isset($packages[$name])) {
                continue;
            }
            $seen[$name] = true;
            $dependencies[] = $name;
            array_push($queue, ...self::requires($packages[$name], false));
        }
        sort($dependencies, SORT_STRING);

        return $dependencies;
    }

    /** @return list<string> */
    private static function requires(SourcePackage $package, bool $includeDev): array
    {
        $names = [];
        foreach ($includeDev ? ['require', 'require-dev'] : ['require'] as $section) {
            $requirements = $package->manifest->data[$section] ?? [];
            if (!is_array($requirements)) {
                $path = $package->relativeRoot === '' ? 'composer.json' : $package->relativeRoot . '/composer.json';
                throw new SourceError('Invalid workspace Composer requirements.', $path);
            }
            foreach (array_keys($requirements) as $name) {
                if (is_string($name)) {
                    $names[] = strtolower($name);
                }
            }
        }

        return array_values(array_unique($names));
    }
}
