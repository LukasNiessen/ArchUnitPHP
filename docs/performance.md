# Performance measurements

Run `composer benchmark` for a profile, or `composer benchmark:check` to enforce the same time and
memory budgets as CI. Both commands write `build/performance.json` with the PHP version, OS family,
all individual samples, phase timings, medians, peak memory, cache events, and integrity failures.
Each CI job uploads this report with the test artifacts, including when a budget fails.

## Workload

The generator uses the checked-in templates in `tests/Fixtures/Performance`. Each independent
Composer project contains a classmap interface, a files-autoloaded helper, and groups of PSR-4
domain, application and infrastructure classes. Each group contributes three source files and six
distinct internal dependencies through imports, type declarations, interface implementation, calls
and instantiation. The raw graph includes one additional self-edge per file.

| Size | Groups | Files | Raw edges | Projected edges |
| --- | ---: | ---: | ---: | ---: |
| Small | 10 | 32 | 92 | 60 |
| Medium | 100 | 302 | 902 | 600 |
| Large | 500 | 1,502 | 4,502 | 3,000 |

The same strict rule checks that domain files avoid infrastructure dependencies. Each size runs
three pairs of checks. A cold check starts with a fresh project context and clears the graph cache,
since project contexts share analyses of identical inputs. Its warm counterpart immediately reuses
that context. Operating system file caches and PHP class loading may persist
across pairs. Fixture generation, garbage collection and cleanup occur outside the timed interval.
Each measurement records elapsed wall time using the monotonic clock and the maximum PHP-managed
memory in use after resetting the peak, including the retained graph for a warm check. Debug logging
counts file parses, cache hits and misses and times discovery, parsing, resolution and projection.

Every run must have the expected file and edge counts. Each cold check must miss once and parse
every source. Each warm check must hit once and parse zero files. The integration suite also
exercises a deliberately failing dependency policy against the same generated project.

## Baselines and limits

Initial local PHP 8.3 measurements used Windows with the native temporary directory and Ubuntu
24.04 under WSL with a RAM-backed temporary directory. Values below are medians of three checks
in milliseconds. Peak usage was approximately 5.1, 8.1 and 21.4 MiB across the three sizes.

| Size | Windows cold / warm | Ubuntu cold / warm | Windows limits | Linux limits | Peak limit |
| --- | ---: | ---: | ---: | ---: | ---: |
| Small | 42.5 / 16.8 | 13.4 / 1.2 | 250 / 100 | 100 / 15 | 12 MiB |
| Medium | 561.3 / 160.6 | 107.2 / 9.4 | 2,500 / 800 | 600 / 75 | 20 MiB |
| Large | 2,402.5 / 684.8 | 614.6 / 47.5 | 10,000 / 3,500 | 3,000 / 350 | 48 MiB |

Time limits allow several times the initial medians for host load, PHP differences and filesystem
variance. Memory limits allow roughly twice each measured peak. The gate uses the median wall
time and the largest memory reading, with equality allowed. Hosted runner results can be compared
against these initial local baselines using the JSON artifacts. Budget changes should include the
raw measurements, machine and runtime details and an explanation of the change.

A large Ubuntu cold sample spent about 416 ms parsing, 131 ms resolving symbols, 32 ms discovering
files and 11 ms projecting dependencies. Windows discovery alone took 820 ms in a large cold sample.
Warm checks still discover and hash the source snapshot to detect edits. These profiles preserve
that correctness trade-off. The workload covers predictable static dependencies and does not
estimate vendor-heavy workloads, dynamic application code, or exhaustive cycle enumeration.
