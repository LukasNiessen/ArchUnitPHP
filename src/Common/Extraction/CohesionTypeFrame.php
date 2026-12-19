<?php

declare(strict_types=1);

namespace ArchUnitPHP\Common\Extraction;

use PhpParser\Node;
use PhpParser\Node\Expr;
use PhpParser\Node\Identifier;
use PhpParser\Node\Stmt;

/** @internal Mutable per-type collector state during the parser traversal. */
final class CohesionTypeFrame
{
    /** @var array<string, true> */
    private array $properties = [];
    /** @var array<string, true> */
    private array $knownMethods = [];
    /** @var array<string, array<string, true>> */
    private array $accesses = [];
    /** @var list<string|null> */
    private array $methodStack = [];
    /** @var array<string, true> */
    private array $issues = [];

    public function __construct(private readonly string $name, Stmt\ClassLike $type)
    {
        foreach ($type->getProperties() as $property) {
            if ($property->isStatic()) {
                continue;
            }
            foreach ($property->props as $item) {
                $this->properties[$item->name->toString()] = true;
            }
            if ($property->hooks !== []) {
                $this->issues['Instance property hooks require runtime dispatch.'] = true;
            }
        }
        foreach ($type->getMethods() as $method) {
            $name = strtolower($method->name->toString());
            if (in_array($name, ['__get', '__set', '__isset', '__unset', '__call', '__callstatic'], true)) {
                $this->issues['The type declares magic property access or method dispatch.'] = true;
            }
            if ($name === '__construct') {
                $this->promotedProperties($method);
            }
            if ($method->stmts !== null) {
                $this->knownMethods[$name] = true;
                if (!$method->isStatic() && !in_array($name, ['__construct', '__destruct'], true)) {
                    $this->accesses[$name] = [];
                }
            }
        }
    }

    public function enterFunction(Node\FunctionLike $node): void
    {
        $method = $node instanceof Stmt\ClassMethod ? strtolower($node->name->toString()) : null;
        $this->methodStack[] = $method !== null && isset($this->accesses[$method]) ? $method : null;
    }

    public function leaveFunction(): void
    {
        array_pop($this->methodStack);
    }

    public function observe(Node $node, ?Node $parent): void
    {
        $method = $this->methodStack[count($this->methodStack) - 1] ?? null;
        if ($method === null) {
            return;
        }

        if (
            ($node instanceof Expr\PropertyFetch || $node instanceof Expr\NullsafePropertyFetch)
            && self::isThis($node->var)
        ) {
            if (!$node->name instanceof Identifier || !isset($this->properties[$node->name->toString()])) {
                $this->issues['A method accesses an undeclared or dynamic instance property.'] = true;
            } else {
                $this->accesses[$method][$node->name->toString()] = true;
            }
        } elseif (
            ($node instanceof Expr\MethodCall || $node instanceof Expr\NullsafeMethodCall)
            && self::isThis($node->var)
        ) {
            if (
                !$node->name instanceof Identifier
                || !isset($this->knownMethods[strtolower($node->name->toString())])
            ) {
                $this->issues['A method calls an unresolved instance method.'] = true;
            }
        } elseif ($node instanceof Expr\Variable && self::isThis($node)) {
            $directReceiver = ($parent instanceof Expr\PropertyFetch || $parent instanceof Expr\NullsafePropertyFetch
                || $parent instanceof Expr\MethodCall || $parent instanceof Expr\NullsafeMethodCall)
                && $parent->var === $node;
            if (!$directReceiver) {
                $this->issues['The instance escapes direct property and method access analysis.'] = true;
            }
        } elseif ($node instanceof Expr\Eval_ || $node instanceof Expr\Include_) {
            $this->issues['A method executes additional code in its instance scope.'] = true;
        } elseif ($node instanceof Expr\FuncCall && !$node->name instanceof Node\Name) {
            $this->issues['A method calls a dynamically selected function.'] = true;
        }
    }

    public function facts(): TypeCohesionFacts
    {
        $properties = array_keys($this->properties);
        sort($properties, SORT_STRING);
        $methods = [];
        foreach ($this->accesses as $name => $accesses) {
            $fields = array_keys($accesses);
            sort($fields, SORT_STRING);
            $methods[$name] = $fields;
        }
        ksort($methods, SORT_STRING);
        $issues = array_keys($this->issues);
        sort($issues, SORT_STRING);

        return new TypeCohesionFacts($this->name, $properties, $methods, $issues);
    }

    private function promotedProperties(Stmt\ClassMethod $constructor): void
    {
        foreach ($constructor->params as $parameter) {
            if (!$parameter->isPromoted()) {
                continue;
            }
            if ($parameter->var instanceof Expr\Variable && is_string($parameter->var->name)) {
                $this->properties[$parameter->var->name] = true;
            } else {
                $this->issues['A promoted property name is unavailable.'] = true;
            }
            if ($parameter->hooks !== []) {
                $this->issues['Instance property hooks require runtime dispatch.'] = true;
            }
        }
    }

    private static function isThis(Expr $expression): bool
    {
        return $expression instanceof Expr\Variable && $expression->name === 'this';
    }
}
