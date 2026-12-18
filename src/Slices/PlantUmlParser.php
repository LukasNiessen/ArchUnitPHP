<?php

declare(strict_types=1);

namespace ArchUnitPHP\Slices;

use ArchUnitPHP\Common\Error\UserError;

/** @internal Parser for the documented component-diagram subset. */
final class PlantUmlParser
{
    private const ALIAS = '([A-Za-z_][A-Za-z0-9_]*)';

    public static function parse(string $source): PlantUmlDiagram
    {
        if (preg_match('//u', $source) !== 1 || str_contains($source, "\0")) {
            throw new UserError('PlantUML diagrams must be valid UTF-8 text.');
        }
        $lines = preg_split('/\r\n|\n|\r/', trim($source));
        if ($lines === false || array_shift($lines) !== '@startuml' || array_pop($lines) !== '@enduml') {
            throw new UserError('A slice diagram must start with @startuml and end with @enduml.');
        }

        $components = [];
        $allowed = [];
        $forbidden = [];
        foreach ($lines as $offset => $rawLine) {
            $line = trim($rawLine);
            if ($line === '') {
                continue;
            }
            if (preg_match('/\Acomponent\s+\[([^\]]+)\]\s+as\s+' . self::ALIAS . '\z/', $line, $match) === 1) {
                $alias = $match[2];
                if (isset($components[$alias])) {
                    throw new UserError('Duplicate PlantUML component alias ' . $alias . '.');
                }
                $components[$alias] = PlantUmlLabel::decode($match[1]);
                continue;
            }
            if (preg_match('/\A' . self::ALIAS . '\s+-->\s+' . self::ALIAS . '\z/', $line, $match) === 1) {
                $allowed[] = [$match[1], $match[2]];
                continue;
            }
            $forbidPattern = "/\A' archunit:forbid " . self::ALIAS . ' --> ' . self::ALIAS . '\z/';
            if (preg_match($forbidPattern, $line, $match) === 1) {
                $forbidden[] = [$match[1], $match[2]];
                continue;
            }
            if (str_starts_with($line, "'") && !str_contains($line, 'archunit:forbid')) {
                continue;
            }
            throw new UserError('Unsupported PlantUML slice diagram statement at line ' . ($offset + 2) . '.');
        }

        return new PlantUmlDiagram(
            array_values($components),
            self::resolve($components, $allowed),
            self::resolve($components, $forbidden),
        );
    }

    /**
     * @param array<string, string> $components
     * @param list<array{string, string}> $arcs
     * @return list<DiagramDependency>
     */
    private static function resolve(array $components, array $arcs): array
    {
        $dependencies = [];
        foreach ($arcs as [$source, $target]) {
            if (!isset($components[$source], $components[$target])) {
                throw new UserError('A PlantUML dependency refers to an undefined alias.');
            }
            $dependencies[] = new DiagramDependency($components[$source], $components[$target]);
        }

        return $dependencies;
    }
}
