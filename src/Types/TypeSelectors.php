<?php

declare(strict_types=1);

namespace ArchUnitPHP\Types;

use ArchUnitPHP\Common\Matching\MatchTarget;
use ArchUnitPHP\Common\Matching\Pattern;
use ArchUnitPHP\Common\Source\ProjectRelativePath;

/** @internal Shared subject and object selectors for named types. */
trait TypeSelectors
{
    public function ofKind(TypeKind ...$kinds): static
    {
        $patterns = array_map(static fn (TypeKind $kind): Pattern => Pattern::literal($kind->value), $kinds);

        return $this->refine(MatchTarget::TypeKind, ...$patterns);
    }

    public function withName(Pattern|string ...$patterns): static
    {
        return $this->refine(MatchTarget::TypeName, ...$patterns);
    }

    public function inNamespace(Pattern|string ...$patterns): static
    {
        return $this->refine(MatchTarget::NamespaceName, ...$patterns);
    }

    public function inFile(string ...$paths): static
    {
        $patterns = [];
        foreach ($paths as $path) {
            $patterns[] = Pattern::literal((new ProjectRelativePath($path))->value);
        }

        return $this->refine(MatchTarget::Path, ...$patterns);
    }

    public function inPath(Pattern|string ...$patterns): static
    {
        return $this->refine(MatchTarget::Path, ...$patterns);
    }

    public function inFolder(Pattern|string ...$patterns): static
    {
        return $this->refine(MatchTarget::Folder, ...$patterns);
    }

    public function withAttribute(Pattern|string ...$patterns): static
    {
        return $this->refine(MatchTarget::Attribute, ...$patterns);
    }

    public function extending(Pattern|string ...$patterns): static
    {
        return $this->refine(MatchTarget::ExtendedType, ...$patterns);
    }

    public function implementing(Pattern|string ...$patterns): static
    {
        return $this->refine(MatchTarget::ImplementedType, ...$patterns);
    }

    abstract protected function refine(MatchTarget $target, Pattern|string ...$patterns): static;
}
