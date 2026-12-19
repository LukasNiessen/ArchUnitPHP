<?php

declare(strict_types=1);

namespace ArchUnitPHP\Common\Extraction;

use PhpParser\Node;
use PhpParser\Node\Stmt;
use PhpParser\NodeVisitorAbstract;

/** @internal Shares the parser traversal without retaining application AST nodes in public values. */
final class CohesionFactsCollector extends NodeVisitorAbstract
{
    /** @var list<Node> */
    private array $parents = [];
    /** @var list<CohesionTypeFrame|null> */
    private array $types = [];
    /** @var list<TypeCohesionFacts> */
    private array $facts = [];

    public function enterNode(Node $node): null
    {
        $parent = $this->parents[count($this->parents) - 1] ?? null;
        $this->parents[] = $node;
        if ($node instanceof Stmt\ClassLike) {
            $name = $node->namespacedName?->toString();
            $this->types[] = $name !== null && ($node instanceof Stmt\Class_ || $node instanceof Stmt\Trait_)
                ? new CohesionTypeFrame($name, $node) : null;
            return null;
        }

        $frame = $this->types[count($this->types) - 1] ?? null;
        if ($frame !== null) {
            if ($node instanceof Node\FunctionLike) {
                $frame->enterFunction($node);
            } else {
                $frame->observe($node, $parent);
            }
        }

        return null;
    }

    public function leaveNode(Node $node): null
    {
        if ($node instanceof Stmt\ClassLike) {
            $frame = array_pop($this->types);
            if ($frame !== null) {
                $this->facts[] = $frame->facts();
            }
        } elseif ($node instanceof Node\FunctionLike) {
            $frame = $this->types[count($this->types) - 1] ?? null;
            $frame?->leaveFunction();
        }
        array_pop($this->parents);

        return null;
    }

    /** @return list<TypeCohesionFacts> */
    public function facts(): array
    {
        return $this->facts;
    }
}
