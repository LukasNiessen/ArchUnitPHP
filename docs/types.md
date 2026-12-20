# PHP type rules

Use named classes, interfaces, traits, and enums as architecture subjects.

```php
use ArchUnitPHP\ArchUnit;
use ArchUnitPHP\Testing\ArchAssert;

ArchAssert::passes(ArchUnit::projectTypes()
    ->inNamespace('App\\Domain\\**')
    ->shouldNot()->dependOnTypes()->inNamespace('App\\Infrastructure\\**'));
```

Selectors accept `ofKind()`, `withName()` for qualified names, `inNamespace()`, `inFile()`,
`inPath()`, `inFolder()`, `withAttribute()`, `extending()`, and `implementing()`. Inheritance,
implementation, and attribute selectors use direct declared names. They do not execute or inspect
runtime class hierarchies. `TypeKind` and `TypeInfo` are library-owned values. Supply native
namespace separators or `/` in string globs. Repeated calls combine with AND.

`dependOnTypes()` checks statically resolved named-type references occurring within a named type.
File-level imports alone remain file dependencies. Type evidence retains both type endpoints and
the original source file locations, including dependencies between types declared in the same file.
`haveNoCycles()` checks the graph induced by the selected types and supports either mood and
`CycleOptions`. Conditional or duplicate declarations remain diagnostics. Dependency completeness
is checked conservatively for the source files of selected types. Anonymous classes and runtime
dispatch do not become guessed named-type nodes.

In a multi-package [Composer workspace](workspaces.md), type nodes use the package-qualified
`package/name::Php\\Type` label to preserve separately scoped declarations. `TypeInfo::name`
and the fluent name selectors continue to use the qualified PHP type name.
