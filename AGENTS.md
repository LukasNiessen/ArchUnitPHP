# AGENTS.md

## What this repository is

ArchUnitPHP is the PHP member of the ArchUnitEverything family. It will turn a PHP project into a
directed dependency graph and let users express architecture policy as ordinary tests. Someone who
knows ArchUnitTS, ArchUnitGo, ArchUnitNET, ArchUnitRuby, ArchUnitRust, or ArchUnitZig should
recognise the pipeline and vocabulary without this port fighting PHP or Composer.

This repository begins as a delivery skeleton. Examples describe design intent until an issue and
test establish the corresponding public API.

This file is strong guidance, not a substitute for evidence. When PHP makes a sibling convention
awkward, choose the idiomatic PHP design, explain the deviation in the issue and pull request, and
cover it with tests. Do not copy a sibling's implementation merely because its names look familiar.

## Mental model

```text
SOURCE -> EXTRACT -> PROJECT -> ASSERT -> REPORT
```

- **Source** locates the user's Composer project and configured analysis roots.
- **Extract** is the only stage that understands PHP syntax, symbols, namespaces, and Composer
  autoloading.
- **Project** reshapes raw edges into files, types, namespaces, layers, slices, or report nodes.
- **Assert** is pure and returns data-only violations.
- **Report** formats violations or renders an artifact.

A rule is a value, not an action. Building or branching a rule performs no filesystem I/O, loads no
application code, and runs no Composer scripts. Only a terminal check or export may analyse a
project.

## Intended layout

```text
src/
  Common/
    Assertion/       shared violation data
    Error/           user and technical failures
    Extraction/      PHP and Composer dependency extraction
    FluentApi/       check options and terminal contracts
    Matching/        glob/regex patterns and filters
    Projection/      graph projection and cycle algorithms
    Logging/         explicit per-check logging
  Files/             file rules
  Types/             class, interface, trait, and enum rules
  Namespaces/        namespace-level rules
  Layers/            named-layer policy
  Slices/            grouped component rules and diagrams
  Metrics/           structural and dependency metrics
  Graph/             graph snapshots and renderers
  Testing/           formatting and test-framework adapters
  ArchUnit.php       public facade; delegation only
tests/
  Unit/              pure algorithms and value objects
  Integration/       parser, resolver, and terminal wiring
  Fixtures/          real Composer projects, clean and intentionally violating
```

Composer package coordinates, the root namespace, minimum PHP version, and exact casing are
foundation decisions. Once chosen, keep the conceptual stems above aligned with the sibling ports.

Dependency rules:

1. `Common` depends only on the PHP runtime and deliberately approved parser, Composer, pattern,
   and analysis libraries.
2. Domain modules depend on `Common`, never on one another.
3. Cross-domain terminal and violation aggregation contains contracts and data only, never rule
   behaviour.
4. `Testing` depends on shared contracts and domain violation data, not fluent builders or source
   extraction internals.
5. The public facade may expose every supported domain; nothing inside the library imports it.

Dogfood these boundaries as soon as the files API can express them.

## Data model and invariants

Keep the family vocabulary while using PHP-native shapes:

```text
Edge          { source, target, external, importKinds }
Graph         = collection of Edge
MappedEdge    { sourceLabel, targetLabel }
ProjectedEdge { sourceLabel, targetLabel, cumulatedEdges }
ProjectedNode { label, incoming, outgoing }
MapFunction   = Edge -> MappedEdge | null
Filter        { pattern, target, matching, exclusions }
Violation     closed library-owned data contract with domain variants
CheckOptions  { allowEmptyTests, logging, clearCache, strictness, ... }
Checkable     { check(options?) -> violations or a technical/user failure }
```

The expensive-to-change invariants are:

- Stable identifiers are project-relative UTF-8 strings with `/` separators.
- Every discovered source file receives a self-edge so dependency-free files remain graph nodes.
- Downstream edge projections omit self-edges by default; node projection relies on them.
- Merge parallel `(source, target)` edges and union their import kinds deterministically.
- Globs are user syntax; compile them to one regex/pattern representation at the boundary.
- Violations carry facts, locations, and evidence, not final prose.
- Zero subject matches produce `EmptyTestViolation` by default. An explicit option may allow them.
- Multiple selector calls combine with AND; patterns supplied to one selector combine with OR.
- Ordering is deterministic across operating systems, filesystems, and PHP versions in the support
  matrix.

## PHP extraction baseline

Use a real PHP parser and symbol-aware traversal. Regex scanning is not source analysis.

- Locate projects through `composer.json`, with explicit-root override support.
- Read Composer autoload and autoload-dev configuration: PSR-4, PSR-0 where supported, classmap,
  and files. Do not run Composer scripts or load the analysed application.
- Analyse declarations and references including namespaces and imports; classes, interfaces,
  traits, and enums; inheritance and implementation; trait use; attributes; type declarations;
  object creation; static/member references where resolvable; and constant/function references.
- Track `require`, `require_once`, `include`, and `include_once` separately from symbol dependencies.
  Resolve only statically knowable paths under an explicit policy.
- Distinguish import kinds such as class import, function import, constant import, inheritance,
  implementation, trait use, attribute, type reference, static reference, include, and Composer
  files autoload. Final names belong to the foundation/extraction issues.
- Treat PHP built-ins, extensions, Composer packages, unresolved symbols, and internal files as
  distinct target classes.
- Never autoload or reflect on application classes as the default extraction strategy: doing so can
  execute user code and makes results environment-dependent.
- Dynamic includes, variable class names, runtime aliases, generated code, and framework magic must
  remain honest unresolved diagnostics or documented omissions. Never guess an edge.
- Syntax errors, ambiguous symbols, case mismatches, duplicate definitions, escaped-root paths, and
  missing targets never disappear silently. Strictness is an explicit option.
- Composer workspaces/monorepos and multiple autoload roots require fixture coverage before they are
  declared supported.

PHP users reason in files, namespaces, and types. Files remain the parity baseline; namespace and
type projections are first-class extensions over the same extracted graph, not competing extractors.

## Fluent API

Read every chain aloud as an English architecture sentence:

```text
project files, in folder "src/Api/**", should not depend on files in folder "src/Infrastructure/**"
```

The grammar is entry, scope, mood, predicate, optional object, terminal.

- Entry points are noun phrases: project files, project types, namespaces, layers, slices, graph,
  and metrics.
- Scope methods are prepositional: `withName`, `inFolder`, `inPath`, `inFile`, `inNamespace`.
- Mood is exactly `should()` or `shouldNot()`. Do not add synonyms.
- Predicates are bare infinitives: `haveNoCycles`, `haveName`, `beInFolder`, `dependOnFiles`,
  `dependOnExternalModules`, `adhereTo`.
- Builders are immutable. A stored partial rule can be branched without either branch changing it.
- Mood is data threaded into one assertion algorithm, not duplicated positive and negative logic.
- Optional knobs live in named options values, not growing positional parameter lists.
- The universal terminal returns structured results. Test adapters decide how a failing rule becomes
  a PHPUnit/Pest failure.

PHP method names use `camelCase`, types use `PascalCase`, and namespaces follow the chosen Composer
root. Preserve sibling word choices even when casing differs.

## Errors, violations, and reporting

- A **violation** means the code disagrees with a valid architecture rule. Return it as data.
- A **user error** means a selector, pattern, option, or rule is invalid.
- A **technical error** means parsing, resolution, I/O, dependency configuration, or the environment
  prevented a trustworthy check.
- Do not throw merely because an architecture rule failed. Test adapters throw or fail only at the
  integration boundary.
- Formatting, numbering, colour, path shortening, and source excerpts belong in `Testing`/reporting.
- Escape every generated DOT, Mermaid, D2, JSON, CSV, HTML, and PlantUML value and test hostile input.

## Metrics

PHP has functions, closures, classes, interfaces, traits, enums, namespaces, methods, properties,
and dependency graphs. Define each metric mathematically before exposing it. LCOM, abstractness,
instability, and distance metrics are appropriate only when their inputs match their published
meaning. Framework magic or unresolved dynamic references must not silently become zero.

## PHP-specific conventions

- Use Composer's standard `src/` layout and PSR-compatible autoloading once coordinates are decided.
- Prefer immutable/readonly value objects where supported by the chosen PHP baseline; do not mutate
  fluent builders in place.
- Keep parser nodes and Composer objects internal. Public values are library-owned and stable.
- Core rule evaluation is framework-agnostic. Provide a direct assertion helper, then native
  PHPUnit integration; Pest should work through its PHPUnit foundation without a second core.
- Static-analysis and style tools, their levels, and the PHP version matrix are pinned in the
  foundation issue and enforced in CI. Do not weaken them per-file to make a change pass.
- No global container, hidden singleton cache, application bootstrap, or process-wide error handler.
  Caches are explicit, keyed by all analysis inputs, and clearable. The one sanctioned process-wide
  state is `GraphCache`'s shared store: at most two analyses, every reuse re-verified against the
  files the analysis read, rebuilt by `clearGraphCache: true`, and reset between tests with
  `GraphCache::clearShared()`. Do not add other process-wide caches.

## Quality bar

- Pure algorithms: exhaustive unit tests over hand-built graphs and values.
- Parser and resolver: table-driven fixtures for every supported syntax/import kind and failure mode.
- Each terminal: at least one real Composer fixture that passes and one that proves the rule fails.
- Cross-platform paths, case behaviour, symlinks, malformed files, missing targets, monorepos, and
  cache invalidation receive explicit tests.
- Public diagnostics and renderers: deterministic golden tests plus escaping tests.
- Test adapters: prove helpful output and correct source/test failure attribution.
- Performance work: checked-in representative fixtures, cold and warm measurements, stated budgets.
- README examples become executable acceptance tests when their API exists.

Before every pull request, run the repository's formatter, static analysis, unit tests, integration
tests, and package validation commands defined by the foundation issue.

## Working here

The initial three-file bootstrap is the only direct `main` commit because an empty GitHub repository
has no base branch. After that:

1. Work on one issue at a time.
2. Create a conventional branch such as `feat/12-composer-resolution` or
   `chore/3-pattern-matching` (never an agent-branded branch).
3. Commit coherent, reviewable increments with conventional messages.
4. Open a pull request linked to the issue; include tests, decisions, and trade-offs.
5. Require green checks and review the final diff before merging.
6. Merge and delete the branch, return to clean `main`, then begin the next issue.

Do not keep multiple implementation pull requests open. Issues are roadmap items, not immutable
specifications: if PHP evidence contradicts one, record the finding and adjust the issue before code.

## Adding a rule

1. Write the complete fluent sentence and verify that it reads naturally.
2. Choose the domain; new node vocabulary may justify a new domain.
3. Define the data-only violation type.
4. Implement one pure `gather...Violations` algorithm supporting both moods.
5. Add or reuse projection functions.
6. Add immutable fluent stages and the terminal contract.
7. Wire in the empty-test guard and explicit options.
8. Add framework-neutral formatting and assertion integration.
9. Test the pure algorithm and a real-project pass/fail path.
10. Dogfood the rule when it can express a boundary in this repository.

If a step has no obvious architectural home, stop and revisit the domain design before adding a
shortcut dependency.
