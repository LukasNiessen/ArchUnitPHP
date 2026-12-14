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
