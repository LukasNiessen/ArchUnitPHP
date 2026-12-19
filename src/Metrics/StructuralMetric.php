<?php

declare(strict_types=1);

namespace ArchUnitPHP\Metrics;

enum StructuralMetric: string
{
    case FileCount = 'file-count';
    case NamespaceCount = 'namespace-count';
    case NamedTypeCount = 'named-type-count';
    case ClassCount = 'class-count';
    case AbstractClassCount = 'abstract-class-count';
    case InterfaceCount = 'interface-count';
    case TraitCount = 'trait-count';
    case EnumCount = 'enum-count';
    case AnonymousClassCount = 'anonymous-class-count';
    case FunctionCount = 'function-count';
    case ClosureCount = 'closure-count';
    case MethodCount = 'method-count';
    case PropertyCount = 'property-count';
    case PropertyHookCount = 'property-hook-count';
    case ConditionalTypeCount = 'conditional-type-count';
    case ConditionalFunctionCount = 'conditional-function-count';

    public function definition(): MetricDefinition
    {
        [$label, $description] = match ($this) {
            self::FileCount => ['Files', 'Distinct analyzed PHP files represented by the subject.'],
            self::NamespaceCount => ['Namespaces', 'Distinct declared namespaces including the global namespace.'],
            self::NamedTypeCount => ['Named types', 'Named class, interface, trait, and enum declaration occurrences.'],
            self::ClassCount => ['Classes', 'Named class declaration occurrences, including conditional classes.'],
            self::AbstractClassCount => ['Abstract classes', 'Named class declarations marked abstract.'],
            self::InterfaceCount => ['Interfaces', 'Named interface declaration occurrences.'],
            self::TraitCount => ['Traits', 'Named trait declaration occurrences.'],
            self::EnumCount => ['Enums', 'Named enum declaration occurrences.'],
            self::AnonymousClassCount => ['Anonymous classes', 'Syntactic anonymous class occurrences.'],
            self::FunctionCount => ['Functions', 'Named function declaration occurrences outside class methods.'],
            self::ClosureCount => ['Closures', 'Anonymous function and arrow function expressions.'],
            self::MethodCount => ['Methods', 'Declared class-like methods, including abstract and static methods.'],
            self::PropertyCount => [
                'Properties', 'Declared property names, including constructor-promoted properties.',
            ],
            self::PropertyHookCount => ['Property hooks', 'Declared PHP property get and set hooks.'],
            self::ConditionalTypeCount => ['Conditional types', 'Named types declared inside runtime control scopes.'],
            self::ConditionalFunctionCount => [
                'Conditional functions', 'Named functions declared inside runtime scopes.',
            ],
        };

        return new MetricDefinition('structure.' . $this->value, $label, $description, 'count');
    }
}
