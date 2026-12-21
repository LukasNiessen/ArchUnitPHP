<?php

declare(strict_types=1);

namespace ArchUnitPHP\Layers;

use ArchUnitPHP\Common\Matching\MatchTarget;
use ArchUnitPHP\Common\Matching\Pattern;
use ArchUnitPHP\Common\Matching\PatternSet;
use ArchUnitPHP\Common\Source\ProjectRelativePath;

final readonly class LayerSelector
{
    private function __construct(private PatternSet $selection)
    {
    }

    public static function all(): self
    {
        return new self(PatternSet::all());
    }

    public function inFile(string ...$paths): self
    {
        $patterns = [];
        foreach ($paths as $path) {
            $patterns[] = Pattern::literal((new ProjectRelativePath($path))->value);
        }

        return new self($this->selection->with(MatchTarget::Path, ...$patterns));
    }

    public function inPath(Pattern|string ...$patterns): self
    {
        return new self($this->selection->with(MatchTarget::Path, ...$patterns));
    }

    public function inFolder(Pattern|string ...$patterns): self
    {
        return new self($this->selection->with(MatchTarget::Folder, ...$patterns));
    }

    public function inNamespace(Pattern|string ...$patterns): self
    {
        return new self($this->selection->with(MatchTarget::NamespaceName, ...$patterns));
    }

    public function withType(Pattern|string ...$patterns): self
    {
        return new self($this->selection->with(MatchTarget::TypeName, ...$patterns));
    }

    public function except(Pattern|string ...$patterns): self
    {
        return new self($this->selection->except(MatchTarget::Path, ...$patterns));
    }

    /** @internal */
    public function matches(string $file, string $namespace, ?string $type): bool
    {
        return $this->selection->matches(static fn (MatchTarget $target): ?string => match ($target) {
            MatchTarget::NamespaceName => $namespace,
            MatchTarget::TypeName => $type,
            default => $file,
        });
    }
}
