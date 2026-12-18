<?php

declare(strict_types=1);

namespace ArchUnitPHP\Slices;

use ArchUnitPHP\Common\Error\TechnicalError;
use ArchUnitPHP\Common\Error\UserError;

final readonly class PlantUmlDiagram
{
    /** @var list<string> */
    public array $components;
    /** @var list<DiagramDependency> */
    public array $allowed;
    /** @var list<DiagramDependency> */
    public array $forbidden;

    /**
     * @param list<string> $components
     * @param list<DiagramDependency> $allowed
     * @param list<DiagramDependency> $forbidden
     */
    public function __construct(array $components, array $allowed = [], array $forbidden = [])
    {
        foreach ($components as $component) {
            if ($component === '' || str_contains($component, "\0") || preg_match('//u', $component) !== 1) {
                throw new UserError('Diagram component names must be non-empty UTF-8 strings.');
            }
        }
        if (count(array_unique($components)) !== count($components)) {
            throw new UserError('Duplicate diagram component name.');
        }
        sort($components, SORT_STRING);
        $this->components = $components;

        $allowedByKey = self::validate($components, $allowed);
        $forbiddenByKey = self::validate($components, $forbidden);
        if (array_intersect_key($allowedByKey, $forbiddenByKey) !== []) {
            throw new UserError('A diagram dependency cannot be both allowed and forbidden.');
        }
        $this->allowed = array_values($allowedByKey);
        $this->forbidden = array_values($forbiddenByKey);
    }

    public static function fromSnapshot(SliceSnapshot $snapshot): self
    {
        $components = array_map(static fn (SliceInfo $slice): string => $slice->name, $snapshot->slices);
        $allowed = [];
        foreach ($snapshot->graph->edges as $edge) {
            $allowed[] = new DiagramDependency($edge->sourceLabel, $edge->targetLabel);
        }

        return new self($components, $allowed);
    }

    public static function parse(string $source): self
    {
        return PlantUmlParser::parse($source);
    }

    public static function read(string $path): self
    {
        $source = is_file($path) ? @file_get_contents($path) : false;
        if ($source === false) {
            throw new TechnicalError('Cannot read the PlantUML diagram at ' . $path . '.');
        }

        return self::parse($source);
    }

    public function render(): string
    {
        $lines = ['@startuml'];
        $aliases = [];
        foreach ($this->components as $index => $component) {
            $alias = 's' . $index;
            $aliases["\0" . $component] = $alias;
            $lines[] = 'component [' . PlantUmlLabel::encode($component) . '] as ' . $alias;
        }
        foreach ($this->allowed as $dependency) {
            $lines[] = $aliases["\0" . $dependency->source] . ' --> ' . $aliases["\0" . $dependency->target];
        }
        foreach ($this->forbidden as $dependency) {
            $lines[] = "' archunit:forbid " . $aliases["\0" . $dependency->source]
                . ' --> ' . $aliases["\0" . $dependency->target];
        }
        $lines[] = '@enduml';

        return implode("\n", $lines) . "\n";
    }

    /**
     * @param list<string> $components
     * @param list<DiagramDependency> $dependencies
     * @return array<string, DiagramDependency>
     */
    private static function validate(array $components, array $dependencies): array
    {
        $byKey = [];
        foreach ($dependencies as $dependency) {
            if (
                !in_array($dependency->source, $components, true)
                || !in_array($dependency->target, $components, true)
            ) {
                throw new UserError('A diagram dependency refers to an undefined component.');
            }
            if (isset($byKey[$dependency->key()])) {
                throw new UserError('Duplicate diagram dependency.');
            }
            $byKey[$dependency->key()] = $dependency;
        }
        ksort($byKey, SORT_STRING);

        return $byKey;
    }
}
