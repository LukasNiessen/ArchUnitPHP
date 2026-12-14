# PHP source discovery

An explicit project directory must contain `composer.json`. You can also pass the manifest directly.
With no location, discovery searches upward from the current directory and uses the nearest manifest.
Composer metadata is read as JSON. Discovery does not load the project's autoloader or run Composer.

By default, the source scope comes from the manifest's `psr-4`, `psr-0`, `classmap`, and `files`
entries. Development autoload entries are included unless the caller turns them off. An explicit
list of project-relative roots replaces this scope. A manifest with no autoload paths uses the
project root. Selected files with a `.php` extension are returned in project-relative path order.

The root `vendor` and `.git` directories and a project-relative custom `config.vendor-dir` are
excluded. Discovery skips symbolic links found during a directory walk. An explicit or configured
source path through a symbolic link, a missing path, or a path escaping the project fails the check.
Path identities use `/` and preserve spelling. Discovery currently handles one Composer project and
literal autoload paths. Symbol resolution and workspace support are separate roadmap items.
