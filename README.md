# ArchUnitPHP

ArchUnitPHP is the planned PHP member of the
[ArchUnitEverything](https://github.com/LukasNiessen/ArchUnitTS) family. It will turn a PHP project
into a dependency graph and let teams enforce architecture rules as ordinary tests.

The repository is currently a delivery skeleton. The public API, Composer package, supported PHP
versions, and implementation are tracked in the
[issue backlog](https://github.com/LukasNiessen/ArchUnitPHP/issues).

The intended API should read like an architecture sentence:

```php
$rule = ArchUnit::projectFiles()
    ->inFolder('src/Api/**')
    ->shouldNot()
    ->dependOnFiles()
    ->inFolder('src/Infrastructure/**');

ArchAssert::passes($rule);
```

This is a design target, not a released API.

## Direction

- analyse PHP source without loading or executing the application;
- resolve Composer autoloading and PHP symbol dependencies honestly;
- keep rules lazy, immutable, and recognisable across the ArchUnitEverything libraries;
- return structured violations and integrate with PHPUnit/Pest without coupling the core to them;
- test pure graph algorithms separately from real-project extraction and end-to-end rules.

Read [AGENTS.md](AGENTS.md) before contributing. It defines the architecture baseline, PHP-specific
trade-offs, testing expectations, and issue/branch/pull-request workflow.
