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

## PlantUML component diagrams

```php
$slices = ArchUnit::slices()->byFolder('src/Modules');
$slices->exportPlantUml('components.puml');
ArchAssert::passes($slices->should()->adhereToPlantUml('components.puml'));
```

The supported UTF-8 subset consists of a single `@startuml` / `@enduml` block with component
declarations, directed alias dependencies, blank lines, and single-line comments.

```plantuml
@startuml
component [Orders] as orders
component [Billing] as billing
orders --> billing
' archunit:forbid billing --> orders
@enduml
```

Aliases use ASCII letters, numbers, and underscores, beginning with a letter or underscore.
Component labels use Unicode letters, digits, spaces, periods, and PlantUML `<U+XXXX>` Unicode
text tokens for punctuation and other characters. Generated diagrams encode markup, control
characters, and preprocessor punctuation as tokens. See the PlantUML
[component diagram syntax](https://plantuml.com/component-diagram) and
[Unicode text tokens](https://plantuml.com/en/creole). The parser reads this subset directly
and rejects directives, unsupported statements, undefined aliases, and contradictory declarations.

The diagram lists the exact selected slice graph. A dependency present in the project but absent
from the diagram is missing; a permitted diagram dependency absent from the project is extra.
Actual dependencies matching `archunit:forbid` comments receive a forbidden-dependency violation.
Missing or extra isolated components are also reported. Each proven project dependency retains
original file/reference evidence. An exact diagram comparison requires complete selected-file
analysis in Strict and Diagnostic modes. Use `PlantUmlDiagram::parse($text)` to construct an
in-memory diagram or pass a local diagram path, which is read lazily during the check.
