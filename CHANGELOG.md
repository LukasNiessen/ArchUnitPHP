# Changelog

## 1.0.0

First stable release. The public API follows [Semantic Versioning](https://semver.org/): breaking
changes come only with a new major version and migration notes. Declarations tagged `@internal` are
outside the public API. Install it with `composer require --dev archunit/archunit`.

### Performance

- Installed packages are no longer parsed whole to resolve a symbol. A lookup parses only the
  package's `files` entries, the files at the type's PSR-4 and PSR-0 paths, and the classmap files
  whose text declares a type with the requested short name. Results are unchanged, and a vendor file
  that no lookup needs can no longer fail the analysis.
- Separate entry points in one process now reuse a verified analysis of identical inputs, so a suite
  that creates one entry point per rule analyzes the project once. The process keeps the two most
  recently used shared analyses, and `CheckOptions(clearGraphCache: true)` rebuilds the analysis.

### Fixes

- An installed package that declares autoload folders it does not ship, such as `laravel/pint`, no
  longer fails every check with `MissingSourceRoot`. Lookups in those folders stay unresolved.

## 0.1.0-beta.1

First preview of ArchUnitPHP for PHP 8.3–8.6. Composer coordinates are
`archunit/archunit`. The library is distributed under the MIT license.

### Architecture rules

- Select files, named PHP types, namespaces and slices. Check forbidden dependencies, permitted
  targets, dependency cycles, layer policies and PlantUML diagrams.
- Compose immutable rules, exclude specific matches and attach an architectural rationale with
  `because()`. Inspect structured violations or use the standalone, PHPUnit 12 and Pest 4 adapters.

### Analysis and reporting

- Analyze Composer autoload roots, installed packages, optional workspaces, includes and PHP symbols
  without executing application source. Inspect diagnostics, retain reference evidence and use
  content-verified caching, explicit logging and project-level ignore files.
- Export dependency graphs as HTML, JSON, CSV, DOT, D2 or Mermaid. Measure structural counts,
  cohesion, coupling and distance, define custom metrics and thresholds, and export offline reports.

### Compatibility

The preview covers static references. Variable class names, dynamic includes and calls, runtime
aliases and framework-generated behavior can produce incomplete results. The default strict policy
protects dependency checks from inconclusive passes. See the [extraction contract](docs/extraction.md)
and [support and release guide](docs/releases.md).
