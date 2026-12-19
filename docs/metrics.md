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

## Cohesion

```php
use ArchUnitPHP\Metrics\CohesionMetric;

$values = ArchUnit::metrics()->forTypes()
    ->metric(CohesionMetric::HendersonSellers)->results();
```

For eligible instance methods let `M` be their number, `A` the number of declared instance
properties, and `S_i` the set of properties directly accessed by method `i`.

- `ChidamberKemerer` uses `max(0, P - Q)`, where `P` counts unordered method pairs with disjoint
  property sets and `Q` counts pairs sharing at least one property. See Chidamber and Kemerer,
  [A Metrics Suite for Object Oriented Design (1994)](https://doi.org/10.1109/32.295895).
- `HendersonSellers` uses `(M - sum(|S_i|)/A)/(M - 1)`. It returns zero for full property sharing
  and can exceed one when properties are unused or methods access no instance state. See
  Henderson-Sellers (1996), as formalized by Briand et al. in
  [A Unified Framework for Cohesion Measurement (1997)](https://www.sdml.cs.kent.edu/library/Briand%2797a.pdf).

Both formulas apply to named classes and traits with at least two concrete instance methods and
one instance property. Constructors, destructors, abstract methods and static members are omitted.
Promoted properties are included, and repeated accesses in one method count once. Direct accesses
to `$this->property` include reads and writes. Methods with no direct accesses have empty sets.
Known direct method calls do not expand the called method's access set. Inherited and trait-composed
members, external objects, static property accesses, and nested closure or class bodies are outside
the direct declared-member measurement.

An undeclared or dynamic instance property, unresolved `$this` method call, dynamic function call,
instance alias or escape, magic property or method dispatch, property hook, include or `eval` in an
eligible method makes the result unavailable with an explanation. The public `CohesionInput`
contains the property names, method access sets, and evidence limitations for inspection. Interface,
enum, project, file and namespace cohesion is unavailable under these instance-based definitions.
