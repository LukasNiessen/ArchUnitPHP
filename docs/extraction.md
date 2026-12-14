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
Path identities use `/` and preserve spelling. Discovery currently handles one Composer project.

Composer classmap entries can use `*` in source paths. Classmap exclusions affect classmap lookups
and do not remove files from the analysis scope. The static index consults the classmap first,
followed by PSR-4 and PSR-0 from the longest matching prefix. It verifies candidates against their
declarations. It preserves conflicting files and case mismatches as separate outcomes. `files`
entries retain manifest order as metadata. Analysis never executes the listed files.
See the [Composer autoload schema](https://getcomposer.org/doc/04-schema.md#autoload) and
[PSR-4](https://www.php-fig.org/psr/psr-4/).

## Syntax facts

The PHP-Parser backend reads source as text and returns library-owned facts. Named declarations
carry their qualified name, declaration kind and location. Symbol references carry their kind,
source line and containing named type when available. Grouped aliases are resolved during AST
traversal. An unqualified namespaced function or constant reference retains both the namespaced
candidate and the possible global fallback for the resolver. Dynamic names and runtime dispatch
are outside this extraction step. Malformed PHP reports a technical error with the file and line.

Local resolution searches the declared PHP symbol kind before considering an eligible global
fallback. PHP type and function identities are case insensitive, while constant names preserve
case. Composer path case mismatches are reported separately from PHP identity. Multiple analyzed
declarations remain ambiguous even when a runtime autoloader would prefer one path. A unique
static declaration identifies an architecture dependency. It does not imply the application can
load that declaration at runtime.
