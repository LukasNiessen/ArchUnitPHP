<?php

declare(strict_types=1);

namespace ArchUnitPHP\Common\Projection;

use Closure;

final class GraphMappers
{
    /** @return Closure(Edge): MappedEdge */
    public static function perEdge(): Closure
    {
        return static fn (Edge $edge): MappedEdge => new MappedEdge(
            $edge->source,
            $edge->targetKind === TargetKind::InternalFile
                ? $edge->target
                : $edge->targetKind->value . ':' . $edge->target,
        );
    }

    /** @return Closure(Edge): ?MappedEdge */
    public static function perInternalEdge(): Closure
    {
        return static fn (Edge $edge): ?MappedEdge => $edge->targetKind === TargetKind::InternalFile
            ? new MappedEdge($edge->source, $edge->target)
            : null;
    }

    /**
     * @param callable(string): ?string $transform
     * @return Closure(Edge): ?MappedEdge
     */
    public static function perFile(callable $transform): Closure
    {
        return self::compose(self::perInternalEdge(), static function (MappedEdge $edge) use ($transform): ?MappedEdge {
            $source = $transform($edge->sourceLabel);
            $target = $transform($edge->targetLabel);

            return $source === null || $target === null ? null : new MappedEdge($source, $target);
        });
    }

    /** @return Closure(Edge): ?MappedEdge */
    public static function perFolder(): Closure
    {
        return self::perFile(static fn (string $file): string => dirname($file));
    }

    /** @return Closure(Edge): ?MappedEdge */
    public static function externalPackages(): Closure
    {
        return static fn (Edge $edge): ?MappedEdge => match ($edge->targetKind) {
            TargetKind::ComposerPackage => new MappedEdge($edge->source, $edge->target),
            // Self-edges establish the source nodes even when they have no package dependencies.
            TargetKind::InternalFile => $edge->isSelfEdge() ? new MappedEdge($edge->source, $edge->source) : null,
            default => null,
        };
    }

    /**
     * @param callable(Edge): ?MappedEdge $map
     * @param callable(MappedEdge): ?MappedEdge $transform
     * @return Closure(Edge): ?MappedEdge
     */
    public static function compose(callable $map, callable $transform): Closure
    {
        return static function (Edge $edge) use ($map, $transform): ?MappedEdge {
            $mapped = $map($edge);

            return $mapped === null ? null : $transform($mapped);
        };
    }
}
