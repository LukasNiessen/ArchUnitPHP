<?php

declare(strict_types=1);

namespace ArchUnitPHP\Types;

use ArchUnitPHP\Common\Error\SourceError;
use ArchUnitPHP\Common\Extraction\ProjectAnalysis;
use ArchUnitPHP\Common\Extraction\TypeDeclarationDetails;
use ArchUnitPHP\Common\Matching\MatchTarget;
use ArchUnitPHP\Common\Matching\PatternSet;
use ArchUnitPHP\Common\Source\SourceLocation;

final readonly class TypeInfo
{
    public string $namespace;
    public string $file;
    public bool $conditional;
    /** @var list<string> */
    public array $attributes;
    /** @var list<string> */
    public array $parents;
    /** @var list<string> */
    public array $interfaces;

    private function __construct(
        public TypeKind $kind,
        public string $name,
        public SourceLocation $location,
        TypeDeclarationDetails $details,
        public string $label,
        public ?string $package,
    ) {
        if ($name === '' || preg_match('//u', $name) !== 1) {
            throw new SourceError(
                'Cannot represent declared type identity.',
                $location->path,
                sourceLine: $location->line,
            );
        }

        $separator = strrpos($name, '\\');
        $this->namespace = $separator === false ? '' : substr($name, 0, $separator);
        $this->file = $location->path;
        $this->attributes = $details->attributes;
        $this->parents = $details->parents;
        $this->interfaces = $details->interfaces;
        $this->conditional = $details->conditional;
    }

    /**
     * @internal Uses the already extracted declaration facts.
     * @return list<self>
     */
    public static function collect(ProjectAnalysis $analysis): array
    {
        $types = [];
        foreach ($analysis->factsByFile as $facts) {
            foreach ($facts->declarations as $declaration) {
                $kind = TypeKind::tryFrom($declaration->kind->value);
                if ($kind === null) {
                    continue;
                }
                $details = $declaration->typeDetails
                    ?? throw new SourceError('Type declaration metadata is missing.', $declaration->location->path);
                $types[] = new self(
                    $kind,
                    $declaration->name,
                    $declaration->location,
                    $details,
                    $analysis->source->typeLabel($declaration->location->path, $declaration->name),
                    $analysis->source->packageForFile($declaration->location->path)?->name,
                );
            }
        }

        usort($types, static fn (self $a, self $b): int => strcmp($a->name, $b->name)
            ?: strcmp($a->file, $b->file) ?: (($a->location->line ?? 0) <=> ($b->location->line ?? 0)));

        return $types;
    }

    /** @internal */
    public function matches(PatternSet $selection): bool
    {
        return $selection->matches($this->valueFor(...));
    }

    /** @return string|list<string> */
    private function valueFor(MatchTarget $target): string|array
    {
        return match ($target) {
            MatchTarget::TypeName => $this->name,
            MatchTarget::TypeKind => $this->kind->value,
            MatchTarget::NamespaceName => $this->namespace,
            MatchTarget::Attribute => $this->attributes,
            MatchTarget::ExtendedType => $this->parents,
            MatchTarget::ImplementedType => $this->interfaces,
            default => $this->file,
        };
    }
}
