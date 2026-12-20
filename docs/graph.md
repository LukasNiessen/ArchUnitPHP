# Inspect dependency graphs

```php
use ArchUnitPHP\ArchUnit;

$graph = ArchUnit::graph()
    ->collapseToFolders(2)
    ->excluding('composer-package:**')
    ->reachableFrom('src/Api/**')
    ->snapshot();

foreach ($graph->edges as $edge) {
    echo $edge->source . ' -> ' . $edge->target . PHP_EOL;
}
```

The immutable query is lazy and reuses the project analysis cache between snapshots. Its default
projection uses project-relative file paths. `collapseToFolders()` groups by the containing folder,
or by the first specified number of path segments. `collapseToNamespaces()` uses exact parsed
namespace blocks, including `<global>`. Projection omits dependencies within the same node. External,
resource, and unresolved targets have distinct node kinds; namespace projection retains a file
endpoint when an unresolved reference in a multi-namespace file has no more precise attribution.
`collapseToPackages()` uses selected Composer package ownership, including internal workspace
packages and distinct external Composer module nodes. See [Composer workspaces](workspaces.md).

Node IDs combine the kind and label, for example `internal-file:src/Service.php` and
`composer-package:vendor/package`. Each node contains the list of analyzed files it represents.
Edges contain both endpoint IDs and original reference evidence. Metadata retains the original
analysis diagnostics, including through filtering. A graph is an inspection result and exposes
incomplete analysis explicitly through those diagnostics.

`focus()` selects matched nodes and their immediate neighbors. `reachableFrom()` follows all outgoing
dependencies, and `dependentsOf()` follows all incoming dependencies. Each returns the induced graph
of visited nodes. `excluding()` removes matched nodes and incident edges. Queries accept globs or
`Pattern` values, matching both labels and IDs with `/` separators. They run in chain order after
projection. The same operations are also available directly on `GraphSnapshot`, without new analysis.

## Export

```php
use ArchUnitPHP\Graph\GraphFormat;

$graph->export(GraphFormat::Mermaid, 'dependencies.mmd');
$json = $graph->render(GraphFormat::Json);
```

`GraphFormat` supports DOT, Mermaid, D2, CSV, JSON, and HTML. Both the lazy graph query and the
snapshot provide `render()` to return a document and `export()` to write it to an explicit path.
Diagrams show labeled nodes and dependencies with their reference kinds. JSON preserves the full
snapshot. The CSV has metadata, node, and edge records with JSON data cells; formula-like display
values are prefixed with an apostrophe to avoid spreadsheet interpretation. JSON is suitable for
exact round trips of project-controlled text. HTML is a self-contained, static document with links
between dependency rows and node rows, escaped evidence, and analysis metadata. It uses no scripts
or remote resources and declares a restrictive Content Security Policy.
