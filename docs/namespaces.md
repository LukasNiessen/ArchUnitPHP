# Namespace rules

```php
use ArchUnitPHP\ArchUnit;
use ArchUnitPHP\Testing\ArchAssert;

ArchAssert::passes(ArchUnit::projectNamespaces()
    ->withName('App\\Domain\\**')
    ->shouldNot()->dependOnNamespaces()->withName('App\\Infrastructure\\**'));
```

Namespaces come from the parsed PHP namespace blocks, including blocks with no declarations.
Files without an explicit namespace and bracketed global blocks contribute to `<global>`.
`NamespaceInfo::GLOBAL` is the label for this node. Case variants of a namespace use the first
spelling in lexical order, consistently across files. The namespace selector matches that label.

Select subjects and objects with `withName()` (or `inNamespace()`), `inFile()`, `inPath()`, or
`inFolder()`. File selectors match any constituent file of the namespace.

Dependencies use the namespace of each specific reference and its resolved declaration. A static
include addresses a complete file and contributes a separate dependency to each namespace declared
there. The evidence includes the source file, line, symbol, import kind and namespace endpoints.
`haveNoCycles()` checks the graph induced by the selected namespaces. Both predicates support either
mood. Completeness is checked conservatively for all files containing a selected namespace.
