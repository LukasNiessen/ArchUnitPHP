<?php

declare(strict_types=1);

namespace ArchUnitPHP\Graph;

use ArchUnitPHP\Common\Error\AnalysisDiagnostic;
use ArchUnitPHP\Common\Error\UserError;
use JsonSerializable;

final readonly class SnapshotMetadata implements JsonSerializable
{
    /** @var list<AnalysisDiagnostic> */
    public array $diagnostics;

    /** @param list<AnalysisDiagnostic> $diagnostics */
    public function __construct(
        public SnapshotProjection $projection = SnapshotProjection::Files,
        public ?int $folderDepth = null,
        array $diagnostics = [],
    ) {
        if ($folderDepth !== null && ($projection !== SnapshotProjection::Folders || $folderDepth < 1)) {
            throw new UserError('Folder depth must be positive and applies only to folder projections.');
        }
        usort($diagnostics, static fn (AnalysisDiagnostic $a, AnalysisDiagnostic $b): int => $a->compare($b));
        $this->diagnostics = $diagnostics;
    }

    /** @return array{projection: string, folderDepth: ?int, diagnostics: list<AnalysisDiagnostic>} */
    public function jsonSerialize(): array
    {
        return [
            'projection' => $this->projection->value,
            'folderDepth' => $this->folderDepth,
            'diagnostics' => $this->diagnostics,
        ];
    }
}
