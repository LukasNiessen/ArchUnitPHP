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

## Self-architecture checks

`DogfoodTest` applies the documented module directions to the library's own `src` tree. It
restricts Common to its own code and approved runtime/parser dependencies, each domain to itself
and Common, Testing to shared contracts and explicitly permitted violation data, and the facade
to project configuration and domain entry points. The optional native PHPUnit adapter is the
only permitted Testing package dependency besides the PHP runtime.

The checks use permissive dependency analysis for declared callback invocation boundaries.
They independently reject every extraction diagnostic other than dynamic function calls and the
logging error-class introspection at its designated source location. Ordinary unresolved symbols,
duplicate declarations, invalid includes and other diagnostics fail the suite. This preserves
the PHP library's explicitly dynamic callback APIs while exercising all resolved dependencies.

`tests/Fixtures/DogfoodViolation` uses the same module layout and deliberately forbidden internal
and package dependencies, so each exact dogfood rule must produce an architecture violation on
that negative control. Both checks run in the default PHPUnit integration suite and CI.
