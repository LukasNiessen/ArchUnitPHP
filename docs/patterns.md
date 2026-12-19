# Selector patterns

Each call accepts one or more alternatives. Alternatives within a call use OR. Repeated calls use
AND. Selectors can be reused as starting points for additional conditions. An empty list of patterns
is a `UserError`.

String patterns are whole-value, case-sensitive UTF-8 globs. Use `/` as the separator in file globs.
File candidates use `/` internally on every operating system. `*` matches zero or more characters
inside a segment, `?` matches one character inside a segment, and `**` can cross segments. A full
`**/` segment can match zero folders. A trailing `/**` matches the named folder and its descendants.
Escape a literal `*`, `?` or backslash with a backslash. Other characters, including `[` and `(`,
are literal.

The file name target uses the basename including its extension. The folder target uses the entire
parent path, with the project root represented by the empty string. The path target uses the complete
project-relative file path. Namespace and type-name targets use the qualified PHP name with `/` as
the internal separator. Their string glob forms accept native PHP namespace separators as well.
Matching defaults to the case of the source spelling, including for PHP names.

`Pattern::regex()` accepts a PHP-delimited PCRE expression such as `~^App/Domain(?:/|$)~u`. It
operates on the normalized value and uses the caller's anchors and flags. Malformed patterns are
user errors. An engine error during a check is a technical failure.

`Matcher::fileName()`, `folder()`, `path()`, `namespace()` and `typeName()` prepare the patterns once
and can then match many candidates. The package uses PHP's built-in PCRE2 backend on the supported
PHP versions. Globs become anchored expressions with quoted literals. Explicit regexes can use
PCRE features and run under the host's PCRE resource settings. Keep regex selectors in trusted
architecture tests. A resource limit failure stops the check instead of being treated as an
ordinary non-match. [PHP PCRE settings](https://www.php.net/manual/en/pcre.configuration.php)

## Exclusions

```php
$files = ArchUnit::files()->inFolder('src/**')->except('src/Generated/**');
$rule = $files->shouldNot()->dependOnFiles()->inFolder('src/Infrastructure/**')
    ->except('src/Infrastructure/Contracts/**');
```

File, external-module, type, namespace, layer, slice, and metric selectors support immutable
`except()` companions. An exclusion uses the target of the preceding positive selector, for
example, the folder after `inFolder()`, kind after `ofKind()`, and name after `withName()`.
Without a preceding positive selector the default is the file or module path, qualified type or
namespace name, slice name, metric subject name, or layer file path respectively.

Patterns in each positive selector combine with OR, and successive positive selectors combine
with AND. A subject or object matching any exclusion is removed after the positive selection.
Exclusions accumulate across calls, including when a later positive selector adds another
condition. A selector with multiple candidate values, such as a namespace's files or a type's
attributes, is excluded when any of its candidates matches. A missing candidate never matches an
exclusion. Each refinement returns a new builder, so existing branches can be reused.

Graph queries support `except()` and `excluding()` with the same pattern engine. Graph exclusion
removes matching node labels or IDs and their incident edges at that point in the query chain.
The empty-subject guard still applies to architecture rules after exclusions.
