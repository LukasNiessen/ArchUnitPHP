<?php

declare(strict_types=1);

namespace ArchUnitPHP\Graph;

use ArchUnitPHP\Common\Error\UserError;
use ArchUnitPHP\Common\Source\ProjectRelativePath;
use JsonSerializable;

final readonly class SnapshotNode implements JsonSerializable
{
    public string $id;
    /** @var list<string> */
    public array $files;

    /** @param list<string> $files */
    public function __construct(public SnapshotNodeKind $kind, public string $label, array $files = [])
    {
        if ($label === '' || str_contains($label, "\0") || preg_match('//u', $label) !== 1) {
            throw new UserError('Snapshot node labels must be non-empty UTF-8 strings.');
        }
        $this->id = $kind->value . ':' . $label;
        $files = array_map(static fn (string $file): string => (new ProjectRelativePath($file))->value, $files);
        $files = array_values(array_unique($files));
        sort($files, SORT_STRING);
        $this->files = $files;
    }

    /** @return array{id: string, label: string, kind: string, files: list<string>} */
    public function jsonSerialize(): array
    {
        return ['id' => $this->id, 'label' => $this->label, 'kind' => $this->kind->value, 'files' => $this->files];
    }
}
