# Project discovery exclusions

Place `.archignore` alongside the project's `composer.json` to omit generated or other project-specific PHP files from analysis. It is read automatically before parsing, including when source roots are explicitly configured.

```text
# Omit generated sources, except the public contract
src/generated/
!src/generated/Contract.php
**/cache/*.php
```

- Blank lines and lines beginning with `#` after trimming spaces and tabs are ignored. UTF-8, an optional UTF-8 BOM, LF and CRLF line endings are supported.
- Patterns are relative, case-sensitive paths. Both `/` and `\` are path separators. `*` matches within a segment, `?` matches one character within a segment, and `**` can cross segments. A trailing separator selects a directory and its descendants. Use `**/name.php` for matching at any depth.
- A leading `!` re-includes matching files. The last matching line wins. Prefix a literal initial `!` or `#` with `./`.
- An ignore file filters only files already eligible for discovery. A negation cannot add files outside the configured Composer or explicit source roots, cross symbolic links, or override the built-in vendor and `.git` exclusions.
- Absolute paths, parent segments, empty patterns after `!`, invalid UTF-8 and NUL bytes in patterns produce `invalid-archignore-pattern` diagnostics containing the ignore file's project-relative path and line. Other valid lines still apply. Strict dependency checks reject incomplete discovery, and coupling measurements record incompleteness. Unreadable or symbolic-linked ignore files are source errors.

In [Composer workspaces](workspaces.md), the workspace root's file applies to paths relative to the workspace root. Each selected nested package can add its own `.archignore` relative to its Composer root. Package rules follow the workspace rules and apply only to files owned by that package, including explicit source selections. A separately selected nested package has independent package rules. Ignore files elsewhere inside source directories are not loaded. Installed vendor packages are classified using their Composer autoload metadata regardless of their own ignore files.

Ignore files are part of the analysis cache fingerprint. Creating, editing or removing one invalidates the previous discovery, even when the resulting file membership is identical. References to excluded declarations remain subject to normal unresolved-symbol and include diagnostics.
