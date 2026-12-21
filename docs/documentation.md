# Documentation builds and versions

The website is generated from the README and Markdown guides using the development-only CommonMark
renderer locked in `composer.lock`. Public API signatures come from the library's own classes,
interfaces and enums. Declarations tagged `@internal` are omitted. No analyzed project's classes
are loaded. PHP code fences are syntax-checked, Markdown links are mapped and checked, and rendered
HTML links and heading anchors are verified before the build completes.

```bash
composer install
composer docs:build
```

Open `build/site/index.html` locally. The pages are static, with a shared local stylesheet and no
network or JavaScript dependency. For the same checkout, version and dependency lock the build
produces the same page content. Builds use relative links, so the preview works offline or in a
repository subdirectory.

The website's root is the development preview of `main`. The **Versions** page links to immutable
versioned documentation generated from each reachable, annotated `vX.Y.Z` or prerelease tag that
contains the documentation tooling. Each tag uses its own checked-in guides, API and Composer lock.
The version name appears in the header. To build a tagged checkout locally, run
`php tools/docs/build.php build/site v0.1.0-beta.1` with that exact tag checked out.

The documentation workflow builds on pull requests and main pushes, and exposes the generated
site as an artifact. Only main may deploy through the `github-pages` environment. Repository
maintainers must enable GitHub Actions as the Pages publishing source once in repository settings.
After creating a release tag, run the documentation workflow on main to add its versioned site.
See [GitHub Pages publishing configuration](https://docs.github.com/en/pages/getting-started-with-github-pages/configuring-a-publishing-source-for-your-github-pages-site).
