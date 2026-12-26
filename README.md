# ArchUnitPHP - Architecture Testing

<div align="center">
  <img align="center" src="https://raw.githubusercontent.com/dragonsec-ai/ArchUnitPHP/main/assets/logo-rounded.png" width="150" height="150" alt="ArchUnitPHP Logo">

<!-- spacer -->
<p></p>

[![License: MIT](https://img.shields.io/badge/License-MIT-yellow.svg)](https://opensource.org/licenses/MIT) [![Build & tests](https://img.shields.io/github/actions/workflow/status/dragonsec-ai/ArchUnitPHP/ci.yml?branch=main&label=build%20%26%20tests)](https://github.com/dragonsec-ai/ArchUnitPHP/actions/workflows/ci.yml) [![Packagist](https://img.shields.io/packagist/v/archunit/archunit?include_prereleases)](https://packagist.org/packages/archunit/archunit)

</div>

Enforce architecture rules in PHP projects. Check dependency directions between files, namespaces,
types and layers, detect dependency cycles, compare modules with PlantUML diagrams and keep
architecture metrics within limits. Rules are ordinary PHP tests for PHPUnit, Pest or plain PHP,
and the analysis reads PHP and Composer metadata without running your application. ArchUnitPHP is
part of the [ArchUnitEverything](https://github.com/LukasNiessen/ArchUnitTS) family.

_Inspired by the amazing ArchUnit library but we are not affiliated with ArchUnit._

[Quickstart](#-5-min-quickstart) • [Setup](#-setup) • [Features](#-features) • [Error Messages](#-informative-error-messages) • [Configuration](#-debug-logging--configuration) • [Limitations](#-limitations) • [Contributing](#-contributing) • [Documentation](https://dragonsec-ai.github.io/ArchUnitPHP/)

## ⚡ 5 min Quickstart

### Installation

ArchUnitPHP supports PHP 8.3–8.6 on Windows and Linux with Composer 2.11 (CI uses 2.11.4).
The runtime library uses PHP-Parser 5. PHPUnit and Pest are optional.
The first preview, `v0.1.0-beta.1`, is published on Packagist as
[`archunit/archunit`](https://packagist.org/packages/archunit/archunit). Install it as a
development dependency.

```bash
composer require --dev "archunit/archunit:0.1.0-beta.1"
```

### Write your first architecture rule

Examples assume an application with `src/Api`, `src/Domain`, and `src/Infrastructure` directories
and corresponding `App` namespaces. Run them with Composer's autoloader loaded, for example in your
PHPUnit or Pest suite. ArchUnitPHP finds the nearest `composer.json` from the current working
directory. Every facade method also accepts an explicit project path. Prefix standalone example
files with the PHP opening tag.

First we keep the domain independent of the infrastructure.

```php
use ArchUnitPHP\ArchUnit;
use ArchUnitPHP\Testing\ArchAssert;

$rule = ArchUnit::files()
    ->inFolder('src/Domain/**')
    ->shouldNot()->dependOnFiles()->inFolder('src/Infrastructure/**')
    ->because('Domain logic must be independent of persistence adapters.');

ArchAssert::passes($rule);
```

`because()` is optional. It records why the rule exists, and the reason is printed with every
failure of the rule. File rules also support names, folders, paths, cycles, external Composer
modules and custom predicates. The `check()` terminal returns structured violations.
`ArchAssert::passes()` fails the test with formatted evidence when violations exist.
[File rules](docs/files.md)

The same boundary can be stated for PHP types and namespaces.

```php
use ArchUnitPHP\ArchUnit;
use ArchUnitPHP\Testing\ArchAssert;

ArchAssert::passes(ArchUnit::types()
    ->inNamespace('App\\Domain\\**')
    ->shouldNot()->dependOnTypes()->inNamespace('App\\Infrastructure\\**'));

ArchAssert::passes(ArchUnit::namespaces()
    ->withName('App\\Domain\\**')
    ->shouldNot()->dependOnNamespaces()->withName('App\\Infrastructure\\**'));
```

Type selectors also cover kind, attributes, direct inheritance and implementation. Both type and
namespace rules detect cycles. [Type rules](docs/types.md) · [Namespace rules](docs/namespaces.md)

Next we make the layered architecture explicit and check the dependencies between slices.

```php
use ArchUnitPHP\ArchUnit;
use ArchUnitPHP\Layers\LayerSelector;
use ArchUnitPHP\Testing\ArchAssert;

ArchAssert::passes(ArchUnit::layers()
    ->layer('API', LayerSelector::all()->inFolder('src/Api/**'))
    ->layer('Domain', LayerSelector::all()->inFolder('src/Domain/**'))
    ->layer('Infrastructure', LayerSelector::all()->inFolder('src/Infrastructure/**'))
    ->whereLayer('API')->mayOnlyDependOnLayers('Domain')
    ->whereLayer('Domain')->mayNotDependOnLayers('API', 'Infrastructure')
    ->whereLayer('Infrastructure')->mayOnlyDependOnLayers('Domain'));

ArchAssert::passes(ArchUnit::slices()->byNamespace('App')
    ->withName('Domain')->shouldNot()->dependOnSlices()->withName('Infrastructure'));
```

Slices group files by configurable folder or namespace boundaries and support PlantUML architecture
diagrams. [Layer rules](docs/layers.md) · [Slices and PlantUML](docs/slices.md)

### CI Integration

The rules run wherever your tests run. Put them in a PHPUnit or Pest test (see [Setup](#-setup))
and run your suite as usual, for example with `vendor/bin/phpunit` or `vendor/bin/pest`. Your CI
pipeline then checks them along with the rest of your tests.

Additionally, you can export a dependency graph and an architecture report and keep them as CI
artifacts.

```php
use ArchUnitPHP\ArchUnit;
use ArchUnitPHP\Graph\GraphFormat;

$graph = ArchUnit::graph()->collapseToNamespaces();
$graph->export(GraphFormat::Html, 'dependencies.html');
```

Open the HTML file offline, or export DOT, Mermaid, D2, CSV or JSON. Project file dependencies into
folders, namespaces and Composer packages and optionally focus on matching nodes.
[Graph exports](docs/graph.md)

Metric thresholds are rules too, and a report combines metrics, checks and the graph.

```php
use ArchUnitPHP\ArchUnit;
use ArchUnitPHP\Metrics\MetricReport;
use ArchUnitPHP\Metrics\StructuralMetric;
use ArchUnitPHP\Testing\ArchAssert;

$methods = ArchUnit::metrics()->forTypes()->inNamespace('App\\Domain\\**')
    ->metric(StructuralMetric::MethodCount);
$limit = $methods->should()->beBelowOrEqual(10);
ArchAssert::passes($limit);

MetricReport::create()->withMetrics($methods)->withChecks($limit)
    ->withGraph(ArchUnit::graph()->collapseToNamespaces())
    ->export('architecture.html');
```

Metrics include structural counts, cohesion, coupling, abstractness, instability and distance.
Unavailable measurements have an explicit reason. Custom metrics and threshold rules can be
combined in an offline HTML report. [Metrics](docs/metrics.md)

### Architecture Tests and Coding Agents

A coding agent sees a failing rule like any failing test: the rule, its reason and the file and
line of every offending dependency (see [Informative Error Messages](#-informative-error-messages)).
To make an agent aware of your rules _before_ it writes code, add a note to your `AGENTS.md` (or
`CLAUDE.md`, ...), for example:

```markdown
## Architecture rules

- Architecture tests (ArchUnitPHP) in `tests/ArchitectureTest.php` record deliberate design decisions, such as which namespaces may depend on which. They run with the normal test suite (`vendor/bin/phpunit`).
- If one fails, change the code to satisfy it. Change, skip or loosen a rule only if your task includes that.
```

Adapt the path and the command to your project. Give your rules a reason with `because()`: whoever
fixes a violation, person or agent, then sees why the rule exists.

## 🚐 Setup

The regular assertion helper works without any framework. PHPUnit 12 and Pest 4 also support
the native architecture constraint.

### Without a test framework

`ArchAssert::passes($rule)` throws an `ArchitectureAssertionFailed` with the formatted violations
when the rule fails. `ArchAssert::fails($rule)` requires a violation, which is useful for negative
controls. Both accept optional `CheckOptions`. To handle the result yourself, call `$rule->check()`:
it returns the violations as data, and an empty list means that the rule passed.

### PHPUnit

Here is a complete PHPUnit test file.

```php
use ArchUnitPHP\ArchUnit;
use ArchUnitPHP\Testing\PHPUnit\ArchitectureConstraint;
use PHPUnit\Framework\TestCase;

final class ArchitectureTest extends TestCase
{
    public function testDomainIsIndependent(): void
    {
        $rule = ArchUnit::files()->inFolder('src/Domain/**')
            ->shouldNot()->dependOnFiles()->inFolder('src/Infrastructure/**');
        self::assertThat($rule, new ArchitectureConstraint());
    }
}
```

### Pest

The equivalent Pest test is as follows.

```php
use ArchUnitPHP\ArchUnit;
use ArchUnitPHP\Testing\PHPUnit\ArchitectureConstraint;

test('domain is independent', function (): void {
    $rule = ArchUnit::files()->inFolder('src/Domain/**')
        ->shouldNot()->dependOnFiles()->inFolder('src/Infrastructure/**');
    expect($rule)->toMatchConstraint(new ArchitectureConstraint());
});
```

Pass `expectPassing: false` to `ArchitectureConstraint` to require violations, or `options:` to
configure the check.

### Development checkout

To use a development checkout instead of the Packagist release, place ArchUnitPHP beside your
Composer project.

```bash
composer config repositories.archunitphp path ../ArchUnitPHP
composer require --dev "archunit/archunit:@dev"
```

## 🏢 Used By

Organizations whose public repositories use the ArchUnit family of libraries:

- **Neo4j Labs** (ArchUnitTS): [neo4j-labs/nams-plugins](https://github.com/neo4j-labs/nams-plugins)
- **ICTU** (ArchUnitPython): [ICTU/quality-time](https://github.com/ICTU/quality-time)
- **GRAIL lab, Université Laval** (ArchUnitPython): [GRAAL-Research/deepparse](https://github.com/GRAAL-Research/deepparse)
- **Intealth** (ArchUnitTS): [intealth-mda/axc](https://github.com/intealth-mda/axc)
- **agridata.ch** (ArchUnitTS): [agridata-ch/frontend](https://github.com/agridata-ch/frontend)
- **Hikari Systems** (ArchUnitRust): [Hikari-Systems/payment-data-service](https://github.com/Hikari-Systems/payment-data-service)

See the [full list in the ArchUnitTS README](https://github.com/LukasNiessen/ArchUnitTS#-used-by).

_Compiled from public GitHub repositories in December 2026. A listing does not imply endorsement. To be added or removed, please open an issue._

## 🐣 Features

This is an overview of what you can do with ArchUnitPHP. The
[documentation](https://dragonsec-ai.github.io/ArchUnitPHP/) has a guide for each area and the API
reference.

### File rules

Select files with `withName()`, `inFolder()`, `inPath()` or `inFile()`. Then check their
dependencies, names and locations, cycles, Composer package dependencies or a predicate of your own.

```php
use ArchUnitPHP\ArchUnit;
use ArchUnitPHP\Files\FileInfo;
use ArchUnitPHP\Testing\ArchAssert;

ArchAssert::passes(ArchUnit::files()->inFolder('src/**')->should()->haveNoCycles());

ArchAssert::passes(ArchUnit::files()->inFolder('src/Api/**')->should()->haveName('*Controller.php'));

ArchAssert::passes(ArchUnit::files()->inFolder('src/Domain/**')
    ->shouldNot()->dependOnExternalModules()->matching('doctrine/**'));

ArchAssert::passes(ArchUnit::files()->inFolder('src/**')->should()->adhereTo(
    static fn (FileInfo $file): bool => $file->linesOfCode <= 500,
    'Files have at most 500 non-blank lines.',
));
```

`should()->dependOnFiles()` permits only the matching targets, and `shouldNot()` forbids them.
External modules use Composer package names, `php` for the core runtime and `ext-*` for
extensions. [File rules](docs/files.md)

### Type and namespace rules

Select classes, interfaces, traits and enums by kind, qualified name, namespace, file, attribute,
or extended or implemented type. Namespace rules work on the parsed namespace blocks, with global
code as `<global>`.

```php
use ArchUnitPHP\ArchUnit;
use ArchUnitPHP\Testing\ArchAssert;
use ArchUnitPHP\Types\TypeKind;

ArchAssert::passes(ArchUnit::types()->ofKind(TypeKind::InterfaceType)->inNamespace('App\\Domain\\**')
    ->shouldNot()->dependOnTypes()->inNamespace('App\\Infrastructure\\**'));

ArchAssert::passes(ArchUnit::types()->withAttribute('App\\Attribute\\UseCase')
    ->shouldNot()->dependOnTypes()->inNamespace('App\\Api\\**'));

ArchAssert::passes(ArchUnit::namespaces()->withName('App\\**')->should()->haveNoCycles());
```

Inheritance, implementation and attribute selectors use the names declared in the source. They
never load your classes or inspect them at runtime. [Type rules](docs/types.md) ·
[Namespace rules](docs/namespaces.md)

### Layers

Assign code to named layers with `LayerSelector` by file, path, folder, namespace or type, then
constrain them with `mayOnlyDependOnLayers()` and `mayNotDependOnLayers()`. Undefined or
overlapping layers are user errors, and an empty layer fails unless `allowEmptyTests` is enabled.
[Layer rules](docs/layers.md)

### Composer-aware analysis

The source scope comes from your Composer autoload configuration: PSR-4, PSR-0, classmap and
`files` entries. Includes with statically known paths are followed, installed packages are
recognized from Composer's vendor metadata, and dependencies on PHP core, extensions, packages and
unresolved symbols stay distinct. A [`.archignore`](docs/archignore.md) file excludes generated
sources, and an `// archunit:ignore <reference-kind> <target>` comment suppresses one specific
reference. [Extraction contract](docs/extraction.md)

### Rule rationale and reuse

`because('...')` records an architectural reason on a new immutable rule and
carries it to violations and reports. Builders and their selectors can be safely reused.
[Rule rationale](docs/rationale.md)

## 🔎 Pattern Matching System

Selectors take whole-value, case-sensitive globs. Several patterns in one call combine with OR, and
repeated calls combine with AND.

| Glob | Matches |
| --- | --- |
| `*` | Zero or more characters inside one segment |
| `?` | One character inside one segment |
| `**` | Any characters across segments; a full `**/` segment also matches zero folders |
| `src/Domain/**` | The folder itself and everything below it |

File globs use `/` on every operating system. Namespace and type globs also accept the PHP
separator, as in `'App\\Domain\\**'`. For anything a glob cannot express, pass a PCRE expression
such as `Pattern::regex('~^App/Domain(?:/|$)~u')` from `ArchUnitPHP\Common\Matching`.

File, type, namespace, layer, slice, external-module and metric selectors have an immutable
`except()` companion that removes matches after the positive selection.

```php
use ArchUnitPHP\ArchUnit;

$files = ArchUnit::files()->inFolder('src/**')->except('src/Generated/**');
$rule = $files->shouldNot()->dependOnFiles()->inFolder('src/Infrastructure/**')
    ->except('src/Infrastructure/Contracts/**');
```

[Selector syntax](docs/patterns.md)

## 📐 Slices and PlantUML Diagrams

Slices group files into components by folder (`byFolder()`), namespace (`byNamespace()`) or a
regex capture (`byRegex()`). `dependOnEachOther()` and `dependOnSlices()` check the dependencies
between them, and `adhereToPlantUml()` compares the slice graph with a PlantUML component diagram.

```php
use ArchUnitPHP\ArchUnit;
use ArchUnitPHP\Testing\ArchAssert;

ArchAssert::passes(ArchUnit::slices()
    ->byFolder('src/Modules')
    ->withName('Inventory', 'Billing')
    ->shouldNot()->dependOnEachOther());

$slices = ArchUnit::slices()->byFolder('src/Modules');
ArchAssert::passes($slices->should()->adhereToPlantUml('components.puml'));
```

`$slices->exportPlantUml('components.puml')` writes the current slice graph as a diagram to start
from. The check reports components and dependencies that are missing from the diagram or absent
from the code, and dependencies that the diagram forbids with an `archunit:forbid` comment.

```plantuml
@startuml
component [Orders] as orders
component [Billing] as billing
orders --> billing
' archunit:forbid billing --> orders
@enduml
```

[Slices and PlantUML](docs/slices.md)

## 🔗 Dependency Graphs

`ArchUnit::graph()` is a lazy, immutable query over the same analysis. Collapse files into folders,
namespaces or Composer packages, then narrow the graph with `focus()`, `reachableFrom()`,
`dependentsOf()` and `excluding()`.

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

`render()` returns and `export()` writes DOT, Mermaid, D2, CSV, JSON or a self-contained HTML
page. Every edge keeps its original reference evidence, and the snapshot metadata keeps the
analysis diagnostics. [Graph exports](docs/graph.md)

## 📈 Metrics and Reports

Measure the whole project, or its files, namespaces, types, Composer packages or slices.

| Family | Metrics |
| --- | --- |
| Structural counts (`StructuralMetric`) | Files, namespaces, named types, classes, interfaces, traits, enums, abstract and anonymous classes, functions, closures, methods, properties, property hooks and conditional declarations |
| Cohesion (`CohesionMetric`) | Lack of cohesion of methods after Chidamber and Kemerer (`ChidamberKemerer`) and after Henderson-Sellers (`HendersonSellers`) |
| Coupling (`CouplingMetric`) | `AfferentCoupling`, `EfferentCoupling`, `Instability`, `Abstractness`, `Distance`, `ZoneOfPainDistance` and `ZoneOfUselessnessDistance` |
| Custom | `customMetric()` with a `MetricDefinition` and a callback |

```php
use ArchUnitPHP\ArchUnit;
use ArchUnitPHP\Metrics\CouplingMetric;
use ArchUnitPHP\Slices\SliceMapping;

$results = ArchUnit::metrics()->forSlices(SliceMapping::byNamespace('App\\Modules'))
    ->metric(CouplingMetric::Distance)->results();

foreach ($results as $result) {
    echo $result->subject->name . ': ' . $result->measurement->value . PHP_EOL;
}
```

Turn any metric into a rule with `beBelow()`, `beAbove()`, `be()`, `beBelowOrEqual()`,
`beAboveOrEqual()` or `satisfy()`, as in the [Quickstart](#-5-min-quickstart). `MetricReport`
renders metrics, checks and a dependency graph into one offline HTML file.
[Metrics](docs/metrics.md)

## 📦 Composer Workspaces

Analyze several Composer packages of a monorepo together by selecting them explicitly.

```php
use ArchUnitPHP\ArchUnit;
use ArchUnitPHP\Common\Extraction\AnalysisOptions;

$workspace = new AnalysisOptions(workspaceRoots: ['packages/*', 'packages/app/plugins/*']);
$graph = ArchUnit::graph(__DIR__, $workspace)->collapseToPackages()->snapshot();
```

An empty `workspaceRoots` array discovers the local `type: path` repositories of the root
manifest. Each package keeps its own autoload configuration, file IDs stay workspace-relative, and
`collapseToPackages()` and `forPackages()` work per package. [Workspace support](docs/workspaces.md)

## 📢 Informative Error Messages

When a rule fails, the message names the rule, gives its reason and lists every violation with its
source location and evidence. For example, if `src/Domain/Service.php` imports a repository class
on line 5 and uses it as a constructor parameter type on line 9, the first rule of the
[Quickstart](#-5-min-quickstart) fails with:

```text
1 architecture violation.
files.depend-on-files
  Because Domain logic must be independent of persistence adapters.
  1. src/Domain/Service.php:5 has a forbidden dependency on src/Infrastructure/Repository.php (class-import at line 5, type-reference at line 9).
```

`ArchAssert::passes()` and the PHPUnit and Pest constraint use the same formatter. The report is
plain text, and control characters in paths and evidence are escaped. The violations are also
available as data, through `check()` or `ArchitectureAssertionFailed::$violations`.

## 📝 Debug Logging & Configuration

Pass `AnalysisOptions` to an `ArchUnit` entry point to choose what is analyzed, and `CheckOptions`
to a check to configure it.

- **Source scope.** By default, Composer's production and development autoload roots select files.
  Set `AnalysisOptions(sourceRoots: ['src'], includeDev: false)` to limit the scope. Composer path
  repositories or explicit workspace roots enable nested package analysis. A
  [`.archignore`](docs/archignore.md) file filters generated sources before parsing.
- **Empty tests.** A rule matching no subjects produces an empty-selection violation by default.
  Enable `CheckOptions(allowEmptyTests: true)` when an empty scope is intentional.
- **Unresolved dependencies.** Strict checks fail with `IncompleteAnalysis` when unresolved
  evidence affects the result. `ExtractionStrictness::Diagnostic` permits proven violations while
  rejecting an otherwise inconclusive pass. `Permissive` evaluates observed dependencies only.
  Dynamic PHP, runtime aliases and framework-generated behavior have static-analysis limits.
  Syntax errors remain technical errors in every mode.
- **Cache.** Checks reuse the analysis of an identical project, analysis options and PHP runtime,
  including across separate entry points in one process. Source contents, Composer manifests,
  relevant vendor sources and ignore files are verified on each check.
  `CheckOptions(clearGraphCache: true)` rebuilds the analysis instead of reusing one.
- **Logging.** Supply a `CheckLogger` through `CheckOptions` for discovery, cache, parser,
  resolution and check lifecycle events. Logs are silent by default and omit raw source text.

The following check writes its log events as JSON lines to standard error and uses diagnostic
strictness.

```php
use ArchUnitPHP\ArchUnit;
use ArchUnitPHP\Common\FluentApi\CheckOptions;
use ArchUnitPHP\Common\FluentApi\ExtractionStrictness;
use ArchUnitPHP\Common\Logging\CheckLogger;

$logger = new class implements CheckLogger {
    public function log(string $event, array $context = []): void
    {
        fwrite(STDERR, json_encode([$event, $context]) . PHP_EOL);
    }
};

$violations = ArchUnit::files()->inFolder('src/Domain/**')->should()->haveNoCycles()
    ->check(new CheckOptions(logger: $logger, strictness: ExtractionStrictness::Diagnostic));
```

Info is the default log level. Pass `minimumLogLevel: LogLevel::Debug` for per-file parsing
events, and a `correlationId` to tell interleaved checks apart.

Read the [source discovery and extraction contract](docs/extraction.md),
[workspace support](docs/workspaces.md), [selector syntax](docs/patterns.md),
[rule rationale](docs/rationale.md), [logging](docs/logging.md), and
[foundation and compatibility decisions](docs/decisions.md) for precise behavior.

### When a package archive omits tests

Composer distributions sometimes omit folders listed in `autoload-dev`. For a production-only
graph, run the following from the extracted package root with ArchUnitPHP's autoloader loaded.

```php
use ArchUnitPHP\ArchUnit;
use ArchUnitPHP\Common\Extraction\AnalysisOptions;

$graph = ArchUnit::graph(options: new AnalysisOptions(includeDev: false))->snapshot();
```

For checks that include development files, use a full checkout. Restore missing production
files or correct the manifest. Set `sourceRoots` only when intentionally replacing Composer's
scope with specific paths. See [discovery errors](docs/extraction.md#missing-source-roots).

## 🔲 Core Modules

| Module | Responsibility |
| --- | --- |
| [`Common`](https://github.com/dragonsec-ai/ArchUnitPHP/tree/main/src/Common) | Project discovery, PHP and Composer extraction, patterns, graph projection and cycles, check options, logging, violation and report data |
| [`Files`](https://github.com/dragonsec-ai/ArchUnitPHP/tree/main/src/Files) | File rules |
| [`Types`](https://github.com/dragonsec-ai/ArchUnitPHP/tree/main/src/Types) | Class, interface, trait and enum rules |
| [`Namespaces`](https://github.com/dragonsec-ai/ArchUnitPHP/tree/main/src/Namespaces) | Namespace rules |
| [`Layers`](https://github.com/dragonsec-ai/ArchUnitPHP/tree/main/src/Layers) | Named-layer policies |
| [`Slices`](https://github.com/dragonsec-ai/ArchUnitPHP/tree/main/src/Slices) | Slice rules and PlantUML diagrams |
| [`Metrics`](https://github.com/dragonsec-ai/ArchUnitPHP/tree/main/src/Metrics) | Metrics, threshold rules and the HTML report |
| [`Graph`](https://github.com/dragonsec-ai/ArchUnitPHP/tree/main/src/Graph) | Graph queries, snapshots and exports |
| [`Testing`](https://github.com/dragonsec-ai/ArchUnitPHP/tree/main/src/Testing) | Violation formatting, `ArchAssert` and the PHPUnit constraint |
| [`ArchUnit.php`](https://github.com/dragonsec-ai/ArchUnitPHP/blob/main/src/ArchUnit.php) | Public facade |

Each rule domain depends only on itself and `Common`, `Testing` on shared contracts and violation
data, and nothing inside the library imports the facade. ArchUnitPHP checks these
directions on its own source in `DogfoodTest`.

## 🕵️ Technical Deep Dive

Every check runs the same pipeline.

```text
SOURCE -> EXTRACT -> PROJECT -> ASSERT -> REPORT
```

- **Source** locates the Composer project and its analysis roots.
- **Extract** parses PHP with PHP-Parser and resolves namespaces, symbols, includes and Composer
  autoloading into a dependency graph with evidence. It never loads or runs the analyzed code.
- **Project** reshapes the graph into files, types, namespaces, layers, slices or report nodes.
- **Assert** evaluates the rule and returns violations as data.
- **Report** formats violations or renders a graph, diagram or report.

A rule is a value: building or branching it performs no filesystem I/O. Only a terminal such as
`check()` or `export()` analyzes the project, and each check verifies the cached analysis against
the current sources. See the [extraction contract](docs/extraction.md),
[graph projection and cycles](docs/projection.md) and [foundation decisions](docs/decisions.md).

## 🚧 Limitations

ArchUnitPHP is a preview. Until 1.0, breaking public API changes come with a minor version bump
and migration notes.

- **Static analysis only.** Variable class names, dynamic includes and calls, runtime aliases and
  framework-generated behavior can produce incomplete results. Dynamic constructs such as variable
  class names produce diagnostics instead of guessed dependencies, while runtime aliases and
  framework magic stay outside the analysis. The default strict mode fails a check instead of
  letting unresolved evidence pass it. See the [extraction contract](docs/extraction.md).
- **Runtime-dependent classification.** Whether a symbol belongs to PHP core or to an extension
  depends on the extensions loaded in the PHP runtime that runs the check.
- **Unavailable metrics fail thresholds.** Cohesion is unavailable for interfaces and enums, for
  example. A threshold rule fails for every subject whose measurement is unavailable, in either
  mood, so narrow the selection to subjects that the metric applies to.
- **Cycle enumeration is capped.** Cycle rules enumerate up to 1,000 cycles by default and then
  record truncation, keeping the proven cycles. `CycleOptions` sets the limit.
- **Tested platforms.** CI runs on Ubuntu 24.04 and Windows Server 2025 (x64). macOS is not part of
  the matrix.

## 🦊 Contributing

Contributions are welcome. Read the [contribution guidance](AGENTS.md) before you start: it covers
the architecture, the conventions and the workflow.

Use PHP 8.3–8.6 and Composer 2.11. Contributor tools require DOM, mbstring, XML, XMLWriter and ZIP
for the archive smoke test.

```bash
composer install
composer check
```

`composer check` validates the package metadata and runs PHP_CodeSniffer (PSR-12), PHPStan at
level 10 and the PHPUnit suite. That suite includes `ReadmeTest`, which parses every PHP example in
this README and runs the five Quickstart examples against a sample Composer project. The
documentation build checks every link and heading anchor.

Run the clean Composer consumer smoke test using PowerShell 7.4 or newer.

```bash
pwsh -File tests/Integration/package-smoke.ps1 -WithPest
```

See the [acceptance suite](docs/acceptance.md), [performance budgets](docs/performance.md),
[documentation builds](docs/documentation.md) and [release verification](docs/releases.md).
[Changelog](CHANGELOG.md) · [Issue backlog](https://github.com/dragonsec-ai/ArchUnitPHP/issues)

## 💟 Community

### Contributors

[![Contributors](https://contrib.rocks/image?repo=dragonsec-ai/ArchUnitPHP)](https://github.com/dragonsec-ai/ArchUnitPHP/graphs/contributors)

### Questions

Found a bug? Want to discuss a feature? Open an
[issue on GitHub](https://github.com/dragonsec-ai/ArchUnitPHP/issues). The
[documentation](https://dragonsec-ai.github.io/ArchUnitPHP/) has the guides and the API reference.

## 📄 License

This project is under the **MIT** license. See
[LICENSE](https://github.com/dragonsec-ai/ArchUnitPHP/blob/main/LICENSE).
