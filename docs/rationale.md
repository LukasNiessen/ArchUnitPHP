# Rule rationale

Use `because()` on a completed checkable rule to record why an architectural constraint exists.

```php
use ArchUnitPHP\ArchUnit;
use ArchUnitPHP\Testing\ArchAssert;

$rule = ArchUnit::files(__DIR__)
    ->inFolder('src/Domain')
    ->shouldNot()->dependOnFiles()->inFolder('src/Infrastructure')
    ->because('Domain services must be independent of persistence adapters.');

ArchAssert::passes($rule);
```

All built-in file, external dependency, type, namespace, layer, slice, diagram and metric threshold rules support the same method. For a layered architecture, the rationale applies to all of its policies and empty-layer violations. It survives later selector refinements or added layer policies. The text must contain non-whitespace UTF-8 characters and cannot contain NUL bytes.

Calling `because()` returns a separate immutable rule with identical selectors and predicates. Calling it again changes only the new rule's rationale. It does not evaluate the rule or extract the project. Each `check()` performs the ordinary extraction and evaluation once, and passing rules still yield an empty violation list.

Violations expose the explanation through `$violation->rule->rationale` and the optional `rule.rationale` JSON property. The terminal formatter groups violations by rule ID and rationale, and PHPUnit and Pest assertions use the same formatter. The HTML metrics report displays the rationale with each violation and includes it in the serialized evidence. Rules without rationale preserve their previous serialized form.
