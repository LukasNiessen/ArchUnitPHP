<?php

declare(strict_types=1);

namespace ArchUnitPHP\Common\Extraction;

use ArchUnitPHP\Common\Error\AnalysisDiagnostic;
use ArchUnitPHP\Common\Error\DiagnosticCode;
use ArchUnitPHP\Common\Projection\ImportKind;
use ArchUnitPHP\Common\Source\SourceLocation;
use PhpParser\Token;

/** @internal Filters extracted references using actual PHP comment tokens. */
final class IgnoreDirectives
{
    /** @param array<array-key, Token> $tokens */
    public static function apply(string $path, FileFacts $facts, array $tokens): FileFacts
    {
        $symbols = $facts->references;
        $includes = $facts->includes;
        $diagnostics = $facts->diagnostics;
        $suppressed = $facts->suppressed;
        foreach ($tokens as $token) {
            if ($token->id !== T_COMMENT && $token->id !== T_DOC_COMMENT) {
                continue;
            }

            $comment = trim($token->text);
            if (preg_match('~\A(?://|#|/\*+)\s*archunit:ignore\b~', $comment) !== 1) {
                continue;
            }

            $location = new SourceLocation($path, $token->line);
            if (preg_match('~\A//\s*archunit:ignore\s+([a-z-]+)\s+([^\r\n]+)\z~u', $comment, $parts) !== 1) {
                $diagnostics[] = self::diagnostic(DiagnosticCode::InvalidIgnoreDirective, $location);
                continue;
            }

            $kind = ImportKind::tryFrom($parts[1]);
            $target = trim($parts[2]);
            if ($kind === null || $target === '' || str_contains($target, "\0")) {
                $diagnostics[] = self::diagnostic(DiagnosticCode::InvalidIgnoreDirective, $location);
                continue;
            }

            $matchingSymbols = array_filter(
                $symbols,
                static fn (SymbolReference $reference): bool => $reference->location->line === $location->line
                    && $reference->importKind === $kind && $reference->name === $target,
            );
            $matchingIncludes = array_filter(
                $includes,
                static fn (IncludeReference $reference): bool => $reference->location->line === $location->line
                    && $reference->kind === $kind && $reference->path?->value === $target,
            );
            $count = count($matchingSymbols) + count($matchingIncludes);
            if ($count !== 1) {
                $diagnostics[] = self::diagnostic(
                    $count === 0 ? DiagnosticCode::OrphanIgnoreDirective : DiagnosticCode::AmbiguousIgnoreDirective,
                    $location,
                );
                continue;
            }

            foreach (array_keys($matchingSymbols) as $index) {
                unset($symbols[$index]);
            }
            foreach (array_keys($matchingIncludes) as $index) {
                unset($includes[$index]);
            }
            $suppressed[] = new SuppressedReference($kind, $target, $location);
        }

        return new FileFacts(
            $facts->declarations,
            array_values($symbols),
            array_values($includes),
            $diagnostics,
            $suppressed,
            $facts->namespaces,
            $facts->structure,
            $facts->cohesion,
        );
    }

    private static function diagnostic(DiagnosticCode $code, SourceLocation $location): AnalysisDiagnostic
    {
        return new AnalysisDiagnostic($code, $location, ImportKind::IgnoreDirective);
    }
}
