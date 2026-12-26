# PHP source discovery

An explicit project directory must contain `composer.json`. You can also pass the manifest directly.
With no location, discovery searches upward from the current directory and uses the nearest manifest.
Composer metadata is read as JSON. Discovery does not load the project's autoloader or run Composer.

By default, the source scope comes from the manifest's `psr-4`, `psr-0`, `classmap`, and `files`
entries. Development autoload entries are included unless the caller turns them off. An explicit
list of project-relative roots replaces this scope. A manifest with no autoload paths uses the
project root. Selected `.php` and `.inc` files are returned in project-relative path order.

The root `vendor` and `.git` directories and a project-relative custom `config.vendor-dir` are
excluded. Discovery skips symbolic links found during a directory walk. An explicit or configured
source path through a symbolic link, a missing path, or a path escaping the project fails the check.
Path identities use `/` and preserve spelling. Opt in to [Composer workspaces](workspaces.md) for
nested packages. Use [`.archignore`](archignore.md) to exclude generated sources before parsing.

Composer classmap entries can use `*` in source paths. Classmap exclusions affect classmap lookups
and do not remove files from the analysis scope. The static index consults the classmap first,
followed by PSR-4 and PSR-0 from the longest matching prefix. It verifies candidates against their
declarations. It preserves conflicting files and case mismatches as separate outcomes. `files`
entries retain manifest order as metadata. Analysis never executes the listed files.
See the [Composer autoload schema](https://getcomposer.org/doc/04-schema.md#autoload) and
[PSR-4](https://www.php-fig.org/psr/psr-4/).

## Missing source roots

When a selected source path is absent, `MissingSourceRoot` extends `SourceError` with the
project-relative `sourcePath`, the selecting `section` and the owning `manifestPath`. For
example, a workspace can report `packages/billing/tests` from `autoload-dev` in
`packages/billing/composer.json`. An explicit `sourceRoots` entry has no owning manifest.
For wildcard classmaps the missing path is the literal directory before the first wildcard.

Use the [production-only example](../README.md#when-a-package-archive-omits-tests) for archives
that omit the test tree. This excludes development paths for every selected package. Keep the
default when checking a full checkout. Missing production paths and explicitly selected paths
still fail. Invalid paths and symlink escapes are rejected independently of discovery hints.

## Syntax facts

The PHP-Parser backend reads source as text and returns library-owned facts. Named declarations
carry their qualified name, declaration kind and location. Symbol references carry their kind,
source line and containing named type when available. Grouped aliases are resolved during AST
traversal. An import used only as a namespace prefix, such as `use Vendor\Lib;` followed by
`new Lib\Client()`, contributes the concrete reference at its use site. The prefix itself does
not imply a class or package dependency. An unused import or an alias also used directly as a
type retains its class-import evidence. Alias tracking resets for each namespace block.
Missing or ambiguous concrete names still produce diagnostics.
An unqualified namespaced function or constant reference retains both the namespaced
candidate and the possible global fallback for the resolver. Variable classes, variable function
calls, and evaluated code produce explicit diagnostics.
Other runtime dispatch, aliases, and framework-generated code remain outside static inference.
Malformed PHP reports a technical error with the file and line in every strictness mode.

Local resolution searches the declared PHP symbol kind before considering an eligible global
fallback. PHP type and function identities are case insensitive, while constant names preserve
case. Composer path case mismatches are reported separately from PHP identity. Multiple analyzed
declarations remain ambiguous even when a runtime autoloader would prefer one path. A unique
static declaration identifies an architecture dependency. It does not imply the application can
load that declaration at runtime.

## Includes and requires

The four PHP include and require forms keep separate kinds and source lines. The extractor reads
literal strings, concatenation of supported expressions, and the magic constants `__DIR__` and
`__FILE__`. It does not evaluate variables or call functions. Resource wrappers stay resource
references and are never opened.

The include resolver uses an explicit project-relative working directory for `./` and `../` paths.
For other relative literals it also needs an explicit ordered include path. It then checks those
directories, the calling file's directory, and the working directory in order. With those settings
unknown, the include is context-dependent. Known files outside the selected analysis scope,
missing files, and project escapes have distinct statuses. [PHP include behavior](https://www.php.net/manual/en/function.include.php)

## Dependency targets

The classifier keeps internal file identities, installed Composer package names, PHP runtime and
extension names, resources, and unresolved identities distinct. An extension reference retains its
symbol and an `ext-` identity. Platform symbols come from the extensions available to the checking
PHP runtime. The analyzer uses their metadata and never autoloads or reflects on application types.

Installed package evidence comes from Composer 2 `installed.json` and source files inside that
vendor tree. A mapped namespace prefix alone never proves that an external symbol exists. The
classifier checks actual declarations. Missing packages, generated names, and ambiguous owners
remain unresolved. An autoload folder that a package declares but does not ship declares nothing,
as for Composer's autoloader. Includes of installed package files retain the package identity and
file path.

Package files are parsed only when a lookup needs them: the package's `files` autoload entries, the
files at the PSR-4 or PSR-0 paths of a looked-up type, and the classmap files whose text can declare
its short name. The answers equal those of a full parse of every package, but a cold check no longer
parses whole vendor packages, and a file that no lookup needs cannot fail the analysis.

## Dependency graph

The graph includes a self-edge for every analyzed file, including files with no dependencies.
References that share a source file, target identity, and target kind become a single edge. The
edge retains unique evidence ordered by kind, line, and symbol. Unresolved references remain graph
edges with an unresolved target kind. A dependency whose identity cannot be represented as UTF-8
fails analysis with its project-relative source location.

Analysis diagnostics carry the code, source location, reference kind, and target when available.
They distinguish ambiguous and case-mismatched names, missing or out-of-scope targets, include
context, and dynamic constructs. Platform classification describes the checking PHP runtime.

## Explicit reference exclusions

Place `// archunit:ignore <reference-kind> <target>` on the reference's starting line to suppress
exactly one matching reference. For symbol references, use the resolved qualified spelling.
For includes, use the literal evaluated operand. Magic-constant paths begin with `/` relative to
the project root. For example, an import can carry `// archunit:ignore class-import Vendor\Example`.

The directive must uniquely match a reference of the specified kind and target on that line.
Other references and declarations are preserved. Malformed, orphaned, and ambiguous directives
produce diagnostics. Dynamic references stay visible because their targets are unknown. Suppressed
references retain their source location for audit, including through the check logger.

## Analysis cache

Rules derived from one project selector share an analysis cache. Each check verifies the current
source bytes and discovered paths, Composer manifest data, analysis options, and checking runtime.
It also verifies installed package metadata, the package files that resolution read, and
the results of include lookups. A change to any of these inputs rebuilds the graph. Changes outside
the analyzed scope can invalidate an include result when they affect its lookup.

Independent project contexts in one PHP process also reuse each other's analyses when the project,
analysis options and runtime are identical, after the same verification. Besides the analyses that
live project contexts hold, the process keeps only the two most recently used shared analyses.
Pass `new CheckOptions(clearGraphCache: true)` to rebuild the analysis instead of reusing one. The
rebuilt analysis replaces the shared one. Failed analyses never replace successful cache entries.
