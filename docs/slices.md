# Slice rules

Group a modular project by folders, namespaces, or regex captures and inspect dependencies between
the resulting components.

```php
use ArchUnitPHP\ArchUnit;
use ArchUnitPHP\Testing\ArchAssert;

ArchAssert::passes(ArchUnit::slices()
    ->byFolder('src/Modules')
    ->withName('Inventory', 'Billing')
    ->shouldNot()->dependOnEachOther());

ArchAssert::passes(ArchUnit::slices()
    ->byNamespace('App\\Modules')
    ->withName('Orders')
    ->should()->dependOnSlices()->withName('Billing', 'Shipping'));
```

`byFolder(base, depth)` groups by the first `depth` parent-folder segments relative to the base.
`byNamespace(base, depth)` does the same for PHP namespaces, representing nested slice names with
`/`. The depth defaults to one. Files or namespaces directly in the base belong to the `.` slice.
Global PHP code is `<global>` when slicing all namespaces. Code outside the base is excluded.

`byRegex(expression, capture, source)` supports a numbered or named PCRE capture over normalized
file paths or `SliceSource::NamespaceName`; unmatched inputs are excluded. Matching expressions
must produce a non-empty UTF-8 capture. Reuse a mapping with `using(SliceMapping::byRegex(...))`.

Scope either endpoint with `withName()`, `inPath()`, `inFile()`, and `inFolder()`. Intra-slice
dependencies and dependencies outside the mapping are excluded. `shouldNot()->dependOnEachOther()`
forbids dependencies between the selected slices; `should()->dependOnEachOther()` permits only
dependencies within the selection. `dependOnSlices()` uses an explicit object selector. Original
file references are accumulated in either case. An empty subject selection or mapping fails by
default unless `allowEmptyTests` is enabled. `snapshot()` exposes the selected slices and their
induced graph, including isolated slices and analysis diagnostics.
