<?php

declare(strict_types=1);

namespace Bench\Application;

use Bench\Domain\Entity{{index}};
use Shared\Record;

use function Bench\formatId;

final class Service{{index}}
{
    public function make(int $id): Record
    {
        return new Entity{{index}}($id);
    }

    public function label(Record $record): string
    {
        return formatId($record->id());
    }
}
