# Releases

ArchUnitPHP is published on Packagist as `archunit/archunit` under the MIT license. Each release is
an annotated `vX.Y.Z` tag, and the Git tag supplies the Composer version. Releases follow
[Semantic Versioning](https://semver.org/): patch releases fix bugs, minor releases add
backward-compatible features, and breaking public API changes require a major version with
migration notes. A checkout can be verified before publication using a separate consumer that
installs the exact tag from local Git, confirms the installed commit and exercises a failing then
passing rule.

## Supported environments

| Component | Supported |
| --- | --- |
| PHP runtime | 8.3, 8.4, 8.5, 8.6 |
| CI platforms | Ubuntu 24.04 and Windows Server 2025, x64 |
| Composer | 2.11, with 2.11.4 pinned in CI |
| Parser | nikic/php-parser 5.10 or later in the 5.x series |
| Optional test adapters | PHPUnit 12 and Pest 4 |
| Release tools | Git and PowerShell 7.4 or newer, PHP with DOM, mbstring, XML, XMLWriter and ZIP |

See the [changelog](../CHANGELOG.md) for the feature set. The [compatibility policy](decisions.md)
excludes declarations marked `@internal`. Runtime-generated types and dispatch, dynamic file paths
and framework magic have [static analysis limits](extraction.md). Select nested Composer projects
explicitly with [workspaces](workspaces.md). Unavailable metric inputs retain an explanation.
The runtime's loaded extensions affect platform symbol classification.

## Verify the candidate

Start from a reviewed main commit after all eight CI jobs and the documentation build pass.
Record the commit SHA. Check the version and release notes against the proposed tag and ensure
the working tree is clean. For a rehearsal use an isolated clone and keep the tag local.

```bash
git tag -a v1.0.0 -m "ArchUnitPHP 1.0.0"
git checkout --detach v1.0.0
git rev-parse HEAD
composer install --prefer-dist --no-plugins --no-scripts --no-interaction
composer check-platform-reqs
composer check
php tools/docs/build.php build/site v1.0.0
composer benchmark:check
pwsh -File tests/Integration/package-smoke.ps1 -WithPest
pwsh -File tests/Integration/release-smoke.ps1 -Tag v1.0.0
```

The archive smoke test installs locked standalone and Pest consumers. The release smoke test uses
a new manifest and Composer's Git repository driver to resolve the requested tag. It verifies
the installed package version, source commit, platform requirements, production autoloader and
dependency evidence without using a path repository or the development checkout's autoloader.

## Publish and verify

1. A maintainer with repository write access pushes the verified annotated tag to the canonical
   repository. Confirm its target SHA matches the reviewed main commit. A tag push triggers the
   full CI matrix, including the exact-version consumer check and versioned documentation.
2. Require every tagged job to pass. Inspect JUnit, performance and documentation artifacts.
   Create a [GitHub release](https://docs.github.com/en/repositories/releasing-projects-on-github/managing-releases-in-a-repository)
   from the existing tag, not marked as a pre-release, using the changelog entry and the supported
   environments above.
3. Verify that [Packagist](https://packagist.org/packages/archunit/archunit) has synchronized the
   tag. If the GitHub hook has not run, a maintainer uses **Update** on the package page. Confirm
   the package name, tag and source SHA.
4. In a clean checkout of the tag, repeat dependency resolution against Packagist. The following
   command omits the local Git repository and checks the published source reference.

```bash
pwsh -File tests/Integration/release-smoke.ps1 -Tag v1.0.0 -FromPackagist
```

5. Run the [documentation workflow](documentation.md) on main. Verify the main and versioned
   pages, including the API reference and installation command. Record links to the release, package
   and tagged checks in the release notes.

## Rollback and recovery

Before publication, stop at the first failing gate and correct the candidate. Keep every pushed
tag immutable. For a published regression, mark the affected version in the release notes and
changelog, document the affected features, and recommend restoring the last known-good consumer
lockfile with `composer install`. Prepare a patch release with the fix, repeat all checks and verify
the replacement through Packagist. For a site regression, revert the documentation change through
review and redeploy from main. Preserve the failing run and its diagnostic artifacts for comparison.
