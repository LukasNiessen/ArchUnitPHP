# File rules

Use the fluent API from an ordinary PHP test. `check()` returns a list of violations. An empty
list indicates that the rule passed. Invalid input or incomplete analysis raises an exception.

```php
use ArchUnitPHP\ArchUnit;

$rule = ArchUnit::projectFiles()
    ->inFolder('src/Api/**')
    ->shouldNot()->dependOnFiles()->inFolder('src/Infrastructure/**');
$violations = $rule->check();
```

`ArchUnitPHP\Testing\ArchAssert::passes($rule)` checks the same terminal contract and raises an
`ArchitectureAssertionFailed` with formatted violations when the rule fails. `ArchAssert::fails()`
requires a violation and is useful for negative controls. Both methods accept optional `CheckOptions`.
The helper works without any testing framework installed.

## Native test runners

PHPUnit 12 uses `assertThat` with the optional native constraint.

```php
use ArchUnitPHP\Testing\PHPUnit\ArchitectureConstraint;

self::assertThat($rule, new ArchitectureConstraint());
```

Pest 4 accepts the same constraint through its expectation API.

```php
expect($rule)->toMatchConstraint(new ArchitectureConstraint());
```

Pass `expectPassing: false` to the constraint to require violations, or `options:` to configure
the check. The package's independent assertion helper remains available in standalone PHP.
See [Pest expectations](https://pestphp.com/docs/expectations#tomatchconstraintconstraint-constraint).

Selectors accept alternative patterns in one call and combine consecutive calls with AND. `inFile`
matches an exact project-relative identity. Each of `haveName`, `beInFolder`, and `beInPath` tests
the corresponding file name, parent directory, or full path and produces a violation per mismatch.
See [selector patterns](patterns.md).

The positive file dependency rule requires every direct internal dependency of the selected files
to match its object selector. The negated form forbids matching dependencies. Dependencies within
the same file are excluded. The object selector is required. An object pattern with zero matches
is an empty allowlist in a positive rule and an empty denylist in a negative rule. Files with no
direct dependencies satisfy either form. An empty subject selection produces a violation unless
`CheckOptions(allowEmptyTests: true)` is provided.

Default `ExtractionStrictness::Strict` raises `IncompleteAnalysis` if selected sources contain
unresolved dependency evidence. `Diagnostic` mode reports proven violations despite unresolved
evidence and raises `IncompleteAnalysis` when the result would otherwise pass. Choose
`Permissive` explicitly to check known edges regardless of unresolved ones. The exception carries
the relevant diagnostics, and supplying a check logger receives diagnostic events in every mode.

`should()->haveNoCycles()` requires the graph induced by the selected files to be acyclic.
`shouldNot()->haveNoCycles()` requires a cycle in that selected graph. Cycle violations retain every
dependency along the closed path. Optional `CycleOptions` enable real self-loops and set the
enumeration limit. A truncated enumeration still records proven cycles. See [graph projection and cycles](projection.md).

Use `shouldNot()->dependOnExternalModules()->matching('vendor/**')` to forbid a Composer package
family. The positive mood requires every known external dependency to match its object selector.
Modules use Composer package names, `php` for the core runtime, and `ext-*` for extensions. Module
patterns apply to the full identity and use the standard glob or regex semantics. Missing or
unresolved symbols remain analysis diagnostics. Violations contain the module identity, kind,
and the PHP reference evidence.

Supply a pure `callable(FileInfo): bool` and an explanatory message to `adhereTo()`. The immutable
`ArchUnitPHP\Files\FileInfo` contains the exact analyzed source `content`, project-relative `path`,
file `name` without its `extension`, parent `directory`, and `linesOfCode` (nonblank physical
lines). The callable runs once per matching file during a check. Either mood can be used.
An invalid return value or callback exception is a `FilePredicateError`. Violation reports include
the message and file metadata without including the source contents.
