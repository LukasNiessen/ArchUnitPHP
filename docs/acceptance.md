# Acceptance suite

The PHPUnit integration suite analyzes real Composer projects without loading their code.
`tests/Fixtures/Acceptance/clean` and `violating` share the same package structure and exact
fixture dependency version (`acme/toolkit` 1.0.0). Their local vendor sources and installed
metadata are checked in, so the static acceptance checks need no package downloads.

Both projects exercise PSR-4 declarations, classmap types, Composer files functions, static
includes, namespaces and installed Composer package resolution. The Composer files fixture
deliberately throws if executed. The violating project adds a forbidden API/Infrastructure
dependency cycle and a dynamic class reference.

`ArchitectureAcceptanceTest` checks the same file, type, namespace, layer, slice, metric and
custom rules against both projects with the direct helper and the native PHPUnit constraint.
It also verifies the strict unresolved-evidence failure, diagram comparison, all graph formats,
report contents and export failures. Specialized integration suites cover extraction edge cases,
all selector operations, exact thresholds, cache invalidation, and each cycle and rule mood.

Run the normal development gate using `composer check`. The package smoke script additionally
installs an archived package into separate standalone PHP and Pest consumers.
