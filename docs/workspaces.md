# Composer workspaces

```php
use ArchUnitPHP\ArchUnit;
use ArchUnitPHP\Common\Extraction\AnalysisOptions;

$workspace = new AnalysisOptions(workspaceRoots: ['packages/*', 'packages/app/plugins/*']);
$graph = ArchUnit::graph(__DIR__, $workspace)->collapseToPackages()->snapshot();
```

Workspace analysis is explicit. `workspaceRoots: null` uses the ordinary single-package mode.
An empty array discovers local `type: path` repositories from the root Composer manifest.
An explicit array selects root-relative package directories or directory-segment `*`/`?`
patterns. The root package is included. Each selected nested directory must contain a Composer
manifest and a distinct valid Composer package name. Recursive globstars, escaped-root paths,
linked package directories and vendor directories are rejected. Unselected nested Composer
projects are skipped while scanning each selected package.

Each package has its own source roots, PSR-4/PSR-0 prefixes, classmap, files autoload, and
autoload-dev configuration. `includeDev` applies to the analyzed package's own declarations and
require-dev dependencies. Other packages export production autoload declarations only. Resolution
first considers the source package's own declarations, then selected packages reachable via its
declared Composer requirements. Transitive requirements use the dependency's production
`require` section; conflicts between visible dependency declarations are explicit ambiguity
diagnostics. Dependency versions are not solved and no Composer scripts or application code run.
Installed vendor metadata is scoped to the source package's vendor directory, falling back to the
workspace root vendor directory when absent. Selected local package identities are excluded from
external vendor classification.

All file IDs remain workspace-relative. Dependency evidence includes source and destination package
names for internal references. Package graph projection distinguishes internal-package nodes
from installed Composer packages, and `forPackages()` measures each selected package separately.
Type projection uses package-qualified labels such as `workspace/app::App\\Service` in a
multi-package workspace, and type selectors still match the qualified PHP name. Type metrics
distinguish the same PHP name in different isolated packages through their file/package membership.
Namespace grouping can intentionally span packages sharing a namespace; use package graph
projection or file selectors for package-specific architecture boundaries.

Explicit `sourceRoots` are workspace-relative paths distributed across the selected packages.
They override autoload source discovery while keeping the package boundaries. Unselected
dependencies can remain unresolved, as in single-package scoped analysis. The graph cache includes
every selected package manifest, its source membership and relevant vendor metadata.
Workspace and package [`.archignore` rules](archignore.md) can further filter discovered sources.
