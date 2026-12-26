# ArchUnitPHP

Architecture testing for PHP, part of the [ArchUnitEverything](https://github.com/LukasNiessen/ArchUnitTS)
family. Express dependency and structure constraints as ordinary PHP tests, explore dependency graphs,
and measure architecture. Analysis reads PHP and Composer metadata without running your application.

## Installation

ArchUnitPHP supports PHP 8.3–8.6 on Windows and Linux with Composer 2.11 (CI uses 2.11.4).
The runtime library uses PHP-Parser 5. PHPUnit and Pest are optional.
The first preview, `v0.1.0-beta.1`, is published on Packagist as
[`archunit/archunit`](https://packagist.org/packages/archunit/archunit). Install it as a
development dependency.

```bash
composer require --dev "archunit/archunit:0.1.0-beta.1"
```

To use the development checkout before publication, place ArchUnitPHP beside your Composer project.

```bash
composer config repositories.archunitphp path ../ArchUnitPHP
composer require --dev "archunit/archunit:@dev"
```

## Write your first architecture rule

Examples assume an application with `src/Api`, `src/Domain`, and `src/Infrastructure` directories
and corresponding `App` namespaces. Run them with Composer's autoloader loaded, for example in your
PHPUnit or Pest suite. ArchUnitPHP finds the nearest `composer.json` from the current working
directory. Every facade method also accepts an explicit project path. Prefix standalone example
files with the PHP opening tag.

### Files and dependencies

```php
use ArchUnitPHP\ArchUnit;
use ArchUnitPHP\Testing\ArchAssert;

$rule = ArchUnit::files()
    ->inFolder('src/Domain/**')
    ->shouldNot()->dependOnFiles()->inFolder('src/Infrastructure/**')
    ->because('Domain logic must be independent of persistence adapters.');

ArchAssert::passes($rule);
```

File rules also support names, folders, paths, cycles, external Composer modules and custom
predicates. The `check()` terminal returns structured violations. `ArchAssert::passes()` fails
the test with formatted evidence when violations exist. [File rules](docs/files.md)

### Types and namespaces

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

### Layers and slices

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

### Dependency graphs

```php
use ArchUnitPHP\ArchUnit;
use ArchUnitPHP\Graph\GraphFormat;

$graph = ArchUnit::graph()->collapseToNamespaces();
$graph->export(GraphFormat::Html, 'dependencies.html');
```

Open the HTML file offline, or export DOT, Mermaid, D2, CSV or JSON. Project file dependencies into
folders, namespaces and Composer packages and optionally focus on matching nodes.
[Graph exports](docs/graph.md)

### Architecture metrics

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

## Test runner integration

The regular assertion helper works without any framework. PHPUnit 12 and Pest 4 also support
the native architecture constraint. Here is a complete PHPUnit test file.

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

## Analysis options and limitations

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
- **Rationale.** `because('...')` records an architectural reason on a new immutable rule and
  carries it to violations and reports. Builders and their selectors can be safely reused.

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

## Develop locally

Use PHP 8.3–8.6 and Composer 2.11. Contributor tools require DOM, mbstring, XML, XMLWriter and ZIP
for the archive smoke test.

```bash
composer install
composer check
```

Run the clean Composer consumer smoke test using PowerShell 7.4 or newer.

```bash
pwsh -File tests/Integration/package-smoke.ps1 -WithPest
```

See the [acceptance suite](docs/acceptance.md), [performance budgets](docs/performance.md),
[documentation builds](docs/documentation.md), [release verification](docs/releases.md) and
[contribution guidance](AGENTS.md). The project is MIT licensed.
[Changelog](CHANGELOG.md) · [Issue backlog](https://github.com/LukasNiessen/ArchUnitPHP/issues)
