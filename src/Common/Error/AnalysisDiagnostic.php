<?php

declare(strict_types=1);

namespace ArchUnitPHP\Common\Error;

use ArchUnitPHP\Common\Projection\ImportKind;
use ArchUnitPHP\Common\Source\SourceLocation;
use JsonSerializable;

final readonly class AnalysisDiagnostic implements JsonSerializable
{
    public function __construct(
        public DiagnosticCode $code,
        public SourceLocation $location,
        public ImportKind $kind,
        public ?string $detail = null,
    ) {
    }

    /**
     * @return array{
     *     code: string,
     *     location: array{path: string, line: ?int, column: ?int},
     *     kind: string,
     *     detail: ?string,
     * }
     */
    public function jsonSerialize(): array
    {
        return [
            'code' => $this->code->value,
            'location' => $this->location->jsonSerialize(),
            'kind' => $this->kind->value,
            'detail' => $this->detail,
        ];
    }

    public function compare(self $other): int
    {
        return strcmp($this->location->path, $other->location->path)
            ?: (($this->location->line ?? 0) <=> ($other->location->line ?? 0))
            ?: strcmp($this->code->value, $other->code->value)
            ?: strcmp($this->kind->value, $other->kind->value)
            ?: strcmp($this->detail ?? '', $other->detail ?? '');
    }
}
