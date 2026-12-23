<?php

declare(strict_types=1);

namespace ArchUnitPHP\Common\Extraction;

use ArchUnitPHP\Common\Error\AnalysisDiagnostic;
use ArchUnitPHP\Common\Error\DiagnosticCode;
use ArchUnitPHP\Common\Error\SourceError;
use ArchUnitPHP\Common\Projection\ImportKind;
use ArchUnitPHP\Common\Source\SourceLocation;
use PhpParser\Node;
use PhpParser\Node\Expr;
use PhpParser\Node\Name;
use PhpParser\Node\Stmt;
use PhpParser\NodeVisitorAbstract;

/** @internal */
final class AstFactsCollector extends NodeVisitorAbstract
{
    /** @var list<SymbolDeclaration> */
    private array $declarations = [];

    /** @var list<SymbolReference> */
    private array $references = [];

    /** @var array<string, int> Class import positions still eligible for prefix-only use in this block. */
    private array $aliases = [];
    /** @var array<int, true> */
    private array $prefixOnly = [];

    /** @var list<IncludeReference> */
    private array $includes = [];

    /** @var list<AnalysisDiagnostic> */
    private array $diagnostics = [];

    /** @var list<string|null> */
    private array $typeStack = [];
    private int $conditionalDepth = 0;
    private string $namespace = '';
    /** @var list<string> */
    private array $namespaces = [];
    /** @var list<StructureElement> */
    private array $structure = [];

    public function __construct(private readonly string $path)
    {
    }

    public function enterNode(Node $node): null
    {
        $conditional = $this->conditionalDepth > 0;
        if (self::runtimeScope($node)) {
            $this->conditionalDepth++;
        }

        if ($node instanceof Stmt\Namespace_) {
            $this->aliases = [];
            $this->namespace = $node->name?->toString() ?? '';
            $this->namespaces[] = $this->namespace;
        } elseif ($node instanceof Stmt\ClassLike) {
            $this->enterClassLike($node);
        } elseif ($node instanceof Stmt\Use_ || $node instanceof Stmt\GroupUse) {
            $this->imports($node);
        } elseif ($node instanceof Stmt\TraitUse) {
            foreach ($node->traits as $trait) {
                $this->reference($trait, ImportKind::TraitUse);
            }
        } elseif ($node instanceof Node\FunctionLike) {
            $this->type($node->getReturnType());
            $this->functionStructure($node, $conditional);
            if ($node instanceof Stmt\Function_ && $node->namespacedName !== null) {
                $this->declare(DeclarationKind::Function, $node->namespacedName->toString(), $node);
            }
        } elseif ($node instanceof Stmt\Const_ || $node instanceof Stmt\ClassConst) {
            $this->constants($node);
        } elseif ($node instanceof Stmt\Property) {
            $this->type($node->type);
            foreach ($node->props as $property) {
                $this->structure[] = new StructureElement(
                    StructureKind::Property,
                    $this->namespace,
                    $this->sourceType(),
                );
            }
        } elseif ($node instanceof Node\Param) {
            $this->type($node->type);
            if ($node->isPromoted()) {
                $this->structure[] = new StructureElement(
                    StructureKind::Property,
                    $this->namespace,
                    $this->sourceType(),
                );
            }
        } elseif ($node instanceof Stmt\Catch_) {
            foreach ($node->types as $type) {
                $this->reference($type, ImportKind::TypeReference);
            }
        } elseif ($node instanceof Node\Attribute) {
            $this->reference($node->name, ImportKind::Attribute);
        } elseif ($node instanceof Expr\Include_) {
            $this->include($node);
        } else {
            $this->expressionReference($node);
        }

        return null;
    }

    public function leaveNode(Node $node): null
    {
        if ($node instanceof Stmt\Namespace_) {
            $this->namespace = '';
        }
        if ($node instanceof Stmt\ClassLike) {
            array_pop($this->typeStack);
        }
        if (self::runtimeScope($node)) {
            $this->conditionalDepth--;
        }

        return null;
    }

    /** @param list<TypeCohesionFacts> $cohesion */
    public function facts(array $cohesion = []): FileFacts
    {
        $namespaces = array_values(array_unique($this->namespaces === [] ? [''] : $this->namespaces));
        sort($namespaces, SORT_STRING);

        return new FileFacts(
            $this->declarations,
            array_values(array_diff_key($this->references, $this->prefixOnly)),
            $this->includes,
            $this->diagnostics,
            namespaces: $namespaces,
            structure: $this->structure,
            cohesion: $cohesion,
        );
    }

    private function enterClassLike(Stmt\ClassLike $node): void
    {
        $name = $node->namespacedName?->toString();
        $this->typeStack[] = $name;
        $declaration = match (true) {
            $node instanceof Stmt\Interface_ => DeclarationKind::InterfaceType,
            $node instanceof Stmt\Trait_ => DeclarationKind::TraitType,
            $node instanceof Stmt\Enum_ => DeclarationKind::EnumType,
            default => DeclarationKind::ClassType,
        };

        $this->structure[] = new StructureElement(
            $name === null ? StructureKind::AnonymousClass : StructureKind::from($declaration->value),
            $this->namespace,
            $name,
            $name !== null && $this->conditionalDepth > 0,
            $name !== null && $node instanceof Stmt\Class_ && $node->isAbstract(),
        );

        if ($name !== null) {
            $this->declarations[] = new SymbolDeclaration(
                $declaration,
                $name,
                $this->location($node),
                $this->typeDetails($node),
            );
        }

        if ($node instanceof Stmt\Class_ && $node->extends !== null) {
            $this->reference($node->extends, ImportKind::Inheritance);
        }

        if ($node instanceof Stmt\Interface_) {
            foreach ($node->extends as $parent) {
                $this->reference($parent, ImportKind::Inheritance);
            }
        }

        if ($node instanceof Stmt\Class_ || $node instanceof Stmt\Enum_) {
            foreach ($node->implements as $interface) {
                $this->reference($interface, ImportKind::Implementation);
            }
        }
    }

    private function typeDetails(Stmt\ClassLike $node): TypeDeclarationDetails
    {
        $attributes = [];
        foreach ($node->attrGroups as $group) {
            foreach ($group->attrs as $attribute) {
                $attributes[] = self::className($attribute->name);
            }
        }

        $parents = match (true) {
            $node instanceof Stmt\Class_ && $node->extends !== null => [$node->extends],
            $node instanceof Stmt\Interface_ => $node->extends,
            default => [],
        };
        $interfaces = $node instanceof Stmt\Class_ || $node instanceof Stmt\Enum_ ? $node->implements : [];

        return new TypeDeclarationDetails(
            $attributes,
            array_values(array_map(self::className(...), $parents)),
            array_values(array_map(self::className(...), $interfaces)),
            $this->conditionalDepth > 0,
        );
    }

    private function functionStructure(Node\FunctionLike $node, bool $conditional): void
    {
        $kind = match (true) {
            $node instanceof Stmt\Function_ => StructureKind::Function,
            $node instanceof Stmt\ClassMethod => StructureKind::Method,
            $node instanceof Node\PropertyHook => StructureKind::PropertyHook,
            default => StructureKind::Closure,
        };
        $this->structure[] = new StructureElement(
            $kind,
            $this->namespace,
            $kind === StructureKind::Function ? null : $this->sourceType(),
            $kind === StructureKind::Function && $conditional,
        );
    }

    private static function className(Name $name): string
    {
        $resolved = $name->getAttribute('resolvedName');

        return $resolved instanceof Name ? $resolved->toString() : $name->toString();
    }

    private static function runtimeScope(Node $node): bool
    {
        return $node instanceof Node\FunctionLike
            || $node instanceof Stmt\If_
            || $node instanceof Stmt\Switch_
            || $node instanceof Stmt\For_
            || $node instanceof Stmt\Foreach_
            || $node instanceof Stmt\While_
            || $node instanceof Stmt\Do_
            || $node instanceof Stmt\TryCatch;
    }

    private function imports(Stmt\Use_|Stmt\GroupUse $node): void
    {
        $prefix = $node instanceof Stmt\GroupUse ? $node->prefix->toString() . '\\' : '';
        foreach ($node->uses as $use) {
            $type = $use->type === Stmt\Use_::TYPE_UNKNOWN ? $node->type : $use->type;
            [$kind, $importKind] = match ($type) {
                Stmt\Use_::TYPE_FUNCTION => [SymbolKind::Function, ImportKind::FunctionImport],
                Stmt\Use_::TYPE_CONSTANT => [SymbolKind::Constant, ImportKind::ConstantImport],
                default => [SymbolKind::Type, ImportKind::ClassImport],
            };

            if ($kind === SymbolKind::Type) {
                $this->aliases[strtolower($use->getAlias()->toString())] = count($this->references);
            }
            $this->references[] = new SymbolReference(
                $kind,
                $importKind,
                $prefix . $use->name->toString(),
                $this->location($use),
                sourceNamespace: $this->namespace,
            );
        }
    }

    private function constants(Stmt\Const_|Stmt\ClassConst $node): void
    {
        if ($node instanceof Stmt\ClassConst) {
            $this->type($node->type);
            $owner = $this->sourceType();
            if ($owner !== null) {
                foreach ($node->consts as $constant) {
                    $this->declare(
                        DeclarationKind::ClassConstant,
                        $owner . '::' . $constant->name->toString(),
                        $constant,
                    );
                }
            }
        } else {
            foreach ($node->consts as $constant) {
                if ($constant->namespacedName !== null) {
                    $this->declare(DeclarationKind::Constant, $constant->namespacedName->toString(), $constant);
                }
            }
        }
    }

    private function expressionReference(Node $node): void
    {
        if ($node instanceof Expr\New_) {
            if (!$node->class instanceof Stmt\Class_) {
                $this->classReference($node->class, ImportKind::Instantiation);
            }
        } elseif ($node instanceof Expr\Instanceof_) {
            $this->classReference($node->class, ImportKind::TypeReference);
        } elseif (
            $node instanceof Expr\StaticCall
            || $node instanceof Expr\StaticPropertyFetch
            || $node instanceof Expr\ClassConstFetch
        ) {
            $this->classReference($node->class, ImportKind::StaticReference);
        } elseif ($node instanceof Expr\FuncCall) {
            if ($node->name instanceof Name) {
                $this->reference($node->name, ImportKind::FunctionCall, SymbolKind::Function);
            } else {
                $this->diagnostic($node, DiagnosticCode::DynamicCall, ImportKind::FunctionCall);
            }
        } elseif ($node instanceof Expr\Eval_) {
            $this->diagnostic($node, DiagnosticCode::DynamicCode, ImportKind::DynamicCode);
        } elseif (
            $node instanceof Expr\ConstFetch
            && !in_array(strtolower($node->name->toString()), ['true', 'false', 'null'], true)
        ) {
            $this->reference($node->name, ImportKind::ConstantReference, SymbolKind::Constant);
        }
    }

    private function classReference(Name|Expr $class, ImportKind $kind): void
    {
        if ($class instanceof Name) {
            $this->reference($class, $kind);
        } else {
            $this->diagnostic($class, DiagnosticCode::DynamicClass, $kind);
        }
    }

    private function diagnostic(Node $node, DiagnosticCode $code, ImportKind $kind): void
    {
        $this->diagnostics[] = new AnalysisDiagnostic($code, $this->location($node), $kind);
    }

    private function include(Expr\Include_ $node): void
    {
        $kind = match ($node->type) {
            Expr\Include_::TYPE_INCLUDE => ImportKind::Include,
            Expr\Include_::TYPE_INCLUDE_ONCE => ImportKind::IncludeOnce,
            Expr\Include_::TYPE_REQUIRE => ImportKind::Require,
            Expr\Include_::TYPE_REQUIRE_ONCE => ImportKind::RequireOnce,
            default => throw new SourceError('Unknown include syntax.', $this->path),
        };

        $this->includes[] = new IncludeReference(
            $kind,
            $this->location($node),
            $this->includePath($node->expr),
            $this->sourceType(),
            $this->namespace,
        );
    }

    private function includePath(Expr $node): ?IncludePath
    {
        if ($node instanceof Node\Scalar\String_) {
            return new IncludePath($node->value);
        }

        if ($node instanceof Node\Scalar\MagicConst\Dir) {
            $directory = dirname('/' . $this->path);

            return new IncludePath($directory === '/' ? '' : $directory, projectAnchored: true);
        }

        if ($node instanceof Node\Scalar\MagicConst\File) {
            return new IncludePath('/' . $this->path, projectAnchored: true);
        }

        if ($node instanceof Expr\BinaryOp\Concat) {
            $left = $this->includePath($node->left);
            $right = $this->includePath($node->right);
            if ($left !== null && $right !== null && !$right->projectAnchored) {
                return new IncludePath($left->value . $right->value, $left->projectAnchored);
            }
        }

        return null;
    }

    private function type(?Node $node): void
    {
        if ($node instanceof Name) {
            $this->reference($node, ImportKind::TypeReference);
        } elseif ($node instanceof Node\NullableType) {
            $this->type($node->type);
        } elseif ($node instanceof Node\UnionType || $node instanceof Node\IntersectionType) {
            foreach ($node->types as $type) {
                $this->type($type);
            }
        }
    }

    private function reference(Name $node, ImportKind $importKind, SymbolKind $kind = SymbolKind::Type): void
    {
        if ($kind === SymbolKind::Type && $node->isSpecialClassName()) {
            return;
        }

        // Qualified type, function and constant names all use PHP's class alias table.
        // A direct type use keeps its import, regardless of earlier or later prefix uses.
        $alias = strtolower($node->getFirst());
        $position = $this->aliases[$alias] ?? null;
        if ($position !== null) {
            if ($node->isQualified()) {
                $this->prefixOnly[$position] = true;
            } elseif ($node->isUnqualified() && $kind === SymbolKind::Type) {
                unset($this->prefixOnly[$position], $this->aliases[$alias]);
            }
        }

        $resolved = $node->getAttribute('resolvedName');
        $namespaced = $node->getAttribute('namespacedName');
        $name = $resolved instanceof Name ? $resolved->toString() : $node->toString();
        $fallback = null;
        if (!$resolved instanceof Name && $namespaced instanceof Name) {
            $fallback = $name;
            $name = $namespaced->toString();
        }

        $this->references[] = new SymbolReference(
            $kind,
            $importKind,
            $name,
            $this->location($node),
            $fallback,
            $this->sourceType(),
            $this->namespace,
        );
    }

    private function declare(DeclarationKind $kind, string $name, Node $node): void
    {
        $this->declarations[] = new SymbolDeclaration($kind, $name, $this->location($node));
    }

    private function sourceType(): ?string
    {
        return $this->typeStack[count($this->typeStack) - 1] ?? null;
    }

    private function location(Node $node): SourceLocation
    {
        $line = $node->getStartLine();

        return new SourceLocation($this->path, $line > 0 ? $line : null);
    }
}
