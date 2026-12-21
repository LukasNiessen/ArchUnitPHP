<?php

declare(strict_types=1);

namespace ArchUnitPHP\Namespaces;

use ArchUnitPHP\Common\Matching\MatchTarget;
use ArchUnitPHP\Common\Matching\Pattern;
use ArchUnitPHP\Common\Source\ProjectRelativePath;

/** @internal Shared subject and object selectors for namespace rules. */
trait NamespaceSelectors
{
    public function withName(Pattern|string ...$patterns): static
    {
        return $this->refine(MatchTarget::NamespaceName, ...$patterns);
    }

    public function inNamespace(Pattern|string ...$patterns): static
    {
        return $this->withName(...$patterns);
    }

    public function inFile(string ...$paths): static
    {
        $patterns = [];
        foreach ($paths as $path) {
            $patterns[] = Pattern::literal((new ProjectRelativePath($path))->value);
        }

        return $this->refine(MatchTarget::Path, ...$patterns);
    }

    public function inFolder(Pattern|string ...$patterns): static
    {
        return $this->refine(MatchTarget::Folder, ...$patterns);
    }

    public function inPath(Pattern|string ...$patterns): static
    {
        return $this->refine(MatchTarget::Path, ...$patterns);
    }

    abstract protected function refine(MatchTarget $target, Pattern|string ...$patterns): static;
}
