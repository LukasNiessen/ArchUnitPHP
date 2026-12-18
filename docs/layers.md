# Layer rules

Define the layers and their dependency constraints in one immutable architecture.

```php
use ArchUnitPHP\ArchUnit;
use ArchUnitPHP\Layers\LayerSelector;
use ArchUnitPHP\Testing\ArchAssert;

ArchAssert::passes(ArchUnit::layers()
    ->layer('API', LayerSelector::all()->inFolder('src/Api/**'))
    ->layer('Domain', LayerSelector::all()->inNamespace('App\\Domain\\**'))
    ->layer('Storage', LayerSelector::all()->withType('App\\Infrastructure\\**'))
    ->whereLayer('API')->mayOnlyDependOnLayers('Domain')
    ->whereLayer('Domain')->mayNotDependOnLayers('API', 'Storage')
    ->whereLayer('Storage')->mayOnlyDependOnLayers('Domain'));
```

Choose file paths, folders, namespaces, or qualified type names with `LayerSelector`. Multiple
selectors on a layer combine with AND. File and namespace selectors cover code in their matching
scope, while type selectors cover the named type itself. Different scopes in a single file may
belong to distinct layers; overlapping assignments to one scope are a `UserError`. Undefined and
duplicate names also raise `UserError`. An empty declared layer produces `EmptyLayerViolation`
unless `allowEmptyTests` is enabled. The check analyzes the project once for all policies.

Dependencies between distinct defined layers retain original file and reference evidence. Within-layer
dependencies and dependencies whose endpoints are outside the defined layers are ignored. A file-level
import has no source type, and an include targets every assigned layer in the included file.
`mayOnlyDependOnLayers()` with no target names forbids all inter-layer dependencies. Strictness applies
to the source files of each constrained layer.
