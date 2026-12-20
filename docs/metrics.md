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
| `AbstractClassCount` | Named class declarations marked abstract. |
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

## Coupling, instability and abstractness

```php
use ArchUnitPHP\Metrics\CouplingMetric;
use ArchUnitPHP\Slices\SliceMapping;

$values = ArchUnit::metrics()->forSlices(SliceMapping::byNamespace('App\\Modules'))
    ->metric(CouplingMetric::Distance)->results();
```

`forFiles()`, `forNamespaces()`, `forPackages()`, and `forSlices($mapping)` explicitly determine
the node vocabulary. `AfferentCoupling` (`Ca`) counts distinct other nodes with an incoming
dependency to the subject. `EfferentCoupling` (`Ce`) counts distinct nodes the subject depends on.
File, namespace, and slice coupling considers analyzed internal nodes; external modules and
within-node edges are excluded. Package coupling uses each analyzed Composer package and its
observed dependencies on other local workspace packages and installed Composer packages.
It measures the analyzed project graph, so
dependencies from unexamined external consumer projects do not contribute to `Ca`.

`Instability` is `Ce/(Ca+Ce)`, unavailable if both degrees are zero. `Abstractness` is the number
of declared abstract classes and interfaces divided by all declared classes and interfaces in a
namespace, package, or slice. Traits and enums are excluded from this ratio. `Distance` is
`abs(A+I-1)`, and `ZoneOfPainDistance` and `ZoneOfUselessnessDistance` are respectively
`max(0,1-A-I)` and `max(0,A+I-1)` for separate zone thresholds. The formulas adapt Robert C. Martin's
[OO Design Quality Metrics (1994)](https://condor.depaul.edu/dmumaugh/OOT/Design-Principles/oodmetrc.pdf)
to the explicit dependency graph node vocabulary. Abstractness and distance are unavailable for
file or unsupported scopes and when required denominators are zero.

Unresolved and incomplete extraction never silently becomes a complete graph measurement. In
Strict and Diagnostic modes, an incomplete source subject makes its outgoing degree unavailable;
incompleteness anywhere in the participating graph makes incoming degrees unavailable. Permissive
mode returns the observed resolved relationships, with `CouplingInput` completeness flags and
the subject's diagnostics retained for inspection. Ratios based on incomplete input then describe
the observed graph only.

## Custom metrics

```php
use ArchUnitPHP\Metrics\MetricDefinition;
use ArchUnitPHP\Metrics\MetricSubject;
use ArchUnitPHP\Metrics\MetricValue;

$definition = new MetricDefinition('custom.method-density', 'Method density',
    'Declared methods per property.', 'ratio');

$values = ArchUnit::metrics()->forTypes()->customMetric($definition,
    static function (MetricSubject $subject): MetricValue {
        $properties = $subject->count(StructuralMetric::PropertyCount);
        return $properties === 0 ? MetricValue::unavailable('No declared properties.')
            : MetricValue::available($subject->count(StructuralMetric::MethodCount) / $properties);
    })->results();
```

Metric IDs use lowercase ASCII words separated by dots or hyphens. Definitions also require
nonempty label, description and unit values. Callbacks run exactly once per selected subject at
evaluation time, in deterministic subject order. They receive immutable `MetricSubject` values
with structural counts, captured `sourceText($path)` and `sourceContents`, file membership,
dependency evidence, diagnostics and the applicable coupling/cohesion inputs. Namespace and type
dependency evidence is attributed to the respective source scope. Source text remains the complete
captured constituent file, even when it contains multiple namespaces or types. The library never
passes parser nodes or invokes the analyzed PHP code.

For example, a file metric can count bytes using `strlen($subject->sourceText($subject->name))`;
a namespace metric can count `$subject->dependencies`; and a type metric can use declared member
counts or `$subject->cohesion`. Return a finite integer or float, or a `MetricValue`. Unavailable
measurements require an explicit explanation. Nulls, booleans, numeric strings, NaN and infinities
are invalid return values. Callback exceptions and invalid returns raise `CustomMetricError` with
the metric ID and subject identity. The previous exception is preserved.

## Threshold rules

```php
use ArchUnitPHP\Testing\ArchAssert;

ArchAssert::passes(ArchUnit::metrics()->forTypes()->inNamespace('App\\Domain\\**')
    ->metric(StructuralMetric::MethodCount)->should()->beBelowOrEqual(20));
```

Every built-in or custom metric query supports `should()` and `shouldNot()` followed by these
thresholds. Numeric comparisons use exact integer and floating-point values without an implicit
tolerance, and finite thresholds are required.

| Predicate | Comparison |
| --- | --- |
| `beBelow(n)` | `< n` |
| `beAbove(n)` | `> n` |
| `be(n)` | `= n` |
| `beBelowOrEqual(n)` | `<= n` |
| `beAboveOrEqual(n)` | `>= n` |
| `satisfy(fn, description)` | Boolean callback over an available numeric measurement |

Each failed subject yields a `MetricViolation` containing metric metadata, scope, actual value,
expected threshold or predicate description, comparison, mood, and file membership.
An unavailable measurement fails either mood with its reason and never calls a threshold predicate.
An empty subject selection uses the usual `EmptyTestViolation` guard, including the explicit
`allowEmptyTests` option. Predicate callbacks that throw or return a non-boolean are user errors.

## Portable HTML report

```php
use ArchUnitPHP\Metrics\MetricReport;

$metric = ArchUnit::metrics()->forNamespaces()->metric(CouplingMetric::Instability);
MetricReport::create()
    ->withMetrics($metric)
    ->withChecks($metric->should()->beBelowOrEqual(0.8))
    ->withGraph(ArchUnit::graph()->collapseToNamespaces())
    ->export('architecture.html');
```

The immutable report accepts metric queries, precomputed metric results via `withResults()`,
checks, and a lazy graph query or a completed graph snapshot. `render()` returns the HTML document
and `export()` writes it to a local path. Measurements and checks are evaluated at the terminal.
Metric definitions, values, unavailable explanations, extraction diagnostics, check violations and
graph evidence are embedded as structured JSON and readable tables. Captured PHP source text is
excluded from the report. Graph navigation filters a node and its immediate dependencies without
additional analysis.

The HTML contains all styles and scripts and works offline. An embedded Content Security Policy
permits only the exact bundled script and style by SHA-256 hash and disallows network connections.
Tables remain readable with JavaScript disabled. Project-controlled labels and evidence are
escaped for HTML and JSON, and graph navigation uses generated fragment IDs.
