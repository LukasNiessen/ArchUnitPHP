# Foundation decisions

## Package and compatibility

- Composer coordinates are `lukasniessen/archunitphp`. PSR-4 maps `ArchUnitPHP\` to `src/` and
  `ArchUnitPHP\Tests\` to `tests/` for contributors. The package uses the MIT license.
- The runtime floor is PHP 8.3. The initial CI matrix covers PHP 8.3 through 8.6 on Ubuntu and
  Windows. Composer 2.11 is the supported contributor toolchain, with CI pinned to 2.11.4.
  The committed lockfile makes the development tools reproducible. Dependency resolution targets
  PHP 8.3, and CI also checks the actual runtime and extensions.
- The first preview will use a `0.x` version. Patch releases within a minor are backward-compatible.
  Breaking public API changes require a minor bump and migration notes until 1.0. After 1.0 the
  public API follows SemVer. Types tagged `@internal` are outside the public API.

## Static analysis boundary

- Use [nikic/PHP-Parser 5](https://github.com/nikic/PHP-Parser/tree/v5.10.0) when extraction lands.
  Its syntax tree, source positions and namespace name resolution support evidence with file and
  line information. ArchUnitPHP owns dependency resolution and the public evidence model. The
  foundation has zero third-party runtime dependencies. Add the parser as a direct runtime
  dependency with extraction and test the syntax versions that extraction supports.
- Source discovery and extraction read files and Composer metadata as data. They never require the
  target autoloader, execute PHP source, invoke Composer scripts, or use runtime reflection on app
  classes. Unknown dependencies must be visible through diagnostics or explicit coverage limits.
- Canonical project file identities use UTF-8 and `/`, preserving case and spelling. The internal
  `ProjectRelativePath` value checks the lexical form. Discovery will prove physical containment,
  including symlink policy, before creating identities. A native discovery adapter must handle
  filenames that contain literal backslashes before passing them to a separator-normalizing value.

## Rule and failure contracts

- Keep the pipeline in `AGENTS.md`. PHP uses PascalCase types and camelCase methods. Fluent
  builders are immutable and can be reused across rules. A terminal such as `check()` performs
  analysis. Rules return data-only violations, including an explicit empty-selection violation by
  default. Invalid inputs are user errors. Incomplete analysis caused by parsing, resolution or I/O
  is a technical failure. Test adapters format violations and convert them to test failures.
- `UserError` and `TechnicalError` are separate exception families. Source errors expose an optional
  project-relative path and a message authored by the library. They can chain a low-level exception
  for debugging. Reporters use the outer message and structured context, since a cause may include
  machine-specific paths.
- `Checkable::check(?CheckOptions $options = null)` is the framework-neutral terminal. `CheckOptions`
  defaults to rejecting empty selections, silent logging, reusing an existing cache, and strict
  extraction. Prefer named constructor arguments. New options can be appended with defaults without
  changing the terminal signature or the meaning of existing arguments.
- PHPUnit 12.5 exercises the contributor test suite. PHP_CodeSniffer 4 checks PSR-12 and offers
  `phpcbf` for automated fixes. PHPStan runs at level 10 against the declared PHP floor. The Composer
  archive is installed by a separate fixture with developer dependencies, plugins, and scripts
  disabled, so package validation exercises the production autoloader.
