# ArchUnitPHP

ArchUnitPHP is the planned PHP member of the
[ArchUnitEverything](https://github.com/LukasNiessen/ArchUnitTS) family. It will turn a PHP project
into a dependency graph and let teams enforce architecture rules as ordinary tests.

Development starts with the Composer foundation for `lukasniessen/archunitphp`. The package
targets PHP 8.3 and newer. The dependency graph and public rules are tracked in the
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

This example shows the planned rule API. The foundation verifies Composer packaging and
project-relative file identities.

## Develop locally

Use PHP 8.3 through 8.6 and Composer 2.11. The developer tools use DOM, mbstring, XML and XMLWriter.
Enable ZIP for Composer archives and the clean-install check.

```bash
composer install
composer check
```

Use `composer format:check`, `composer analyse`, and `composer test` to run individual checks.
To apply automated formatting fixes, run `vendor/bin/phpcbf` from the checkout. The separate
package smoke test uses PowerShell 7.4 or newer and installs an archive into a fresh Composer
project.

```bash
pwsh -File tests/Integration/package-smoke.ps1
```

See the [foundation decisions](docs/decisions.md) for the version policy and extraction contract.

## Direction

- analyse PHP source without loading or executing the application;
- resolve Composer autoloading and PHP symbol dependencies honestly;
- keep rules lazy, immutable, and recognisable across the ArchUnitEverything libraries;
- return structured violations and integrate with PHPUnit/Pest without coupling the core to them;
- test pure graph algorithms separately from real-project extraction and end-to-end rules.

Read [AGENTS.md](AGENTS.md) before contributing. It defines the architecture baseline, PHP-specific
trade-offs, testing expectations, and issue/branch/pull-request workflow.
