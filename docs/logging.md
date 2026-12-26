# Check logging

Logging is opt-in through `CheckOptions`. There is no global logger or default console output.

```php
use ArchUnitPHP\Common\FluentApi\CheckOptions;
use ArchUnitPHP\Common\Logging\CheckLogger;
use ArchUnitPHP\Common\Logging\LogLevel;

$logger = new class implements CheckLogger {
    public function log(string $event, array $context = []): void
    {
        fwrite(STDERR, json_encode(['event' => $event, 'context' => $context]) . PHP_EOL);
    }
};

$violations = $rule->check(new CheckOptions(logger: $logger,
    minimumLogLevel: LogLevel::Debug, correlationId: 'architecture'));
```

Each event carries its level and, if supplied, a caller-defined correlation ID. Info is the default
minimum level when a sink is provided. Debug adds per-file parsing events, Warning includes
extraction diagnostics and empty selections, and Error includes operation failures.

| Events | Meaning |
| --- | --- |
| `check.started`, `check.selection`, `check.empty-selection`, `check.completed`, `check.failed` | Terminal operation, selected subject count, empty guard, result count or failure category. |
| `source.discovery.started`, `source.discovery.completed` | Project discovery and captured source-file count. |
| `cache.cleared`, `cache.hit`, `cache.miss`, `cache.stored` | Explicit cache invalidation and reuse. |
| `extraction.parse.started`, `extraction.parse.file`, `extraction.parse.completed` | Parser phase and project-relative file paths. |
| `extraction.resolution.started`, `extraction.resolution.completed`, `extraction.diagnostic`, `extraction.reference-ignored` | Resolution counts, diagnostic codes and ignored reference locations. |
| `projection.started`, `projection.completed` | Selected graph or subject projection. |

Cold checks discover, parse, resolve, project and evaluate in that order. Warm checks still verify
the source snapshot and cache inputs, then skip the cached parsing and resolution phases. The first
check of a new entry point is warm when another entry point already analyzed identical inputs. Failed
operations emit their exception category without source text, target symbols, exception messages,
or absolute project paths. A throwing sink produces a technical error; an existing operation
failure remains the original error even if reporting the failure also throws. Interleaved checks
have independent option values, and callers can supply distinct correlation IDs when sharing a sink.
