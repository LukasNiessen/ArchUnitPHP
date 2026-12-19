<?php

declare(strict_types=1);

namespace ArchUnitPHP\Tests\Integration\Common\Logging;

use ArchUnitPHP\Common\Logging\CheckLogger;
use Closure;

final class RecordingLogger implements CheckLogger
{
    /** @var list<array{event: string, context: array<string, bool|int|string|null>}> */
    public array $events = [];

    /** @param (Closure(string, array<string, bool|int|string|null>): void)|null $after */
    public function __construct(private readonly ?Closure $after = null)
    {
    }

    /** @param array<string, bool|int|string|null> $context */
    public function log(string $event, array $context = []): void
    {
        $this->events[] = ['event' => $event, 'context' => $context];
        if ($this->after !== null) {
            ($this->after)($event, $context);
        }
    }

    /** @return list<string> */
    public function names(): array
    {
        return array_column($this->events, 'event');
    }
}
