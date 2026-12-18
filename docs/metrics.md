# Metrics

Metrics measure the shared PHP source snapshot. Building a query does no project I/O.

```php
use ArchUnitPHP\ArchUnit;
use ArchUnitPHP\Metrics\StructuralMetric;

$results = ArchUnit::metrics()
    ->forTypes()->inNamespace('App\\Domain\\**')
    ->metric(StructuralMetric::MethodCount)->results();

foreach ($results as $result) {
    echo $result->subject->name . ': ' . $result->measurement->value . PHP_EOL;
}
```

Choose `forProject()` (the default), `forFiles()`, `forNamespaces()`, or `forTypes()`, and refine
with `withName()`, `inNamespace()`, `inFile()`, `inPath()`, or `inFolder()`. Each result includes
a metric definition, the measured subject and its constituent files, all structural counts,
analysis diagnostics, and a `MetricValue`. Unavailable values have `value === null` and an
explicit reason. A measured zero is available.

## Structural counts

| Metric | Definition |
| --- | --- |
| `FileCount`, `NamespaceCount` | Distinct analyzed files and declared namespaces represented by the subject, including global and empty namespace blocks. |
| `NamedTypeCount`, `ClassCount`, `InterfaceCount`, `TraitCount`, `EnumCount` | Syntactic named declarations, including conditional declaration occurrences. Named type count is the sum of the four kinds. |
| `AnonymousClassCount` | Anonymous class expressions, counted in file, namespace and project scope. |
| `FunctionCount` | Named function declarations, including conditional declarations. |
| `ClosureCount` | Anonymous function and arrow function expressions. |
| `MethodCount` | Declared methods, including interface/abstract and static methods. |
| `PropertyCount` | Individual declared property names, including promoted constructor parameters. |
| `PropertyHookCount` | PHP property hook declarations. Hooks are counted separately from methods and closures. |
| `ConditionalTypeCount`, `ConditionalFunctionCount` | Named declarations within runtime control scopes or other function-like bodies. |

Counts describe syntax and remain available when dependency resolution is incomplete. A parse or
source error prevents measurement and raises a technical error. A type scope with duplicate
case-insensitive qualified declarations returns an unavailable value; file, namespace, and
project counts still include the individual syntactic declarations. Only members directly
declared within a named type contribute to that type’s method and property counts. Trait use and
inheritance are not expanded. Nested named function declarations belong to their namespace,
and anonymous class members remain in file, namespace, and project scope. Measurements never
instantiate types, run code, or reflect on application classes.
