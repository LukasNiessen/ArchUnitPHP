<?php

declare(strict_types=1);

namespace ArchUnitPHP\Common\Projection;

enum ImportKind: string
{
    case Self = 'self';
    case ClassImport = 'class-import';
    case FunctionImport = 'function-import';
    case ConstantImport = 'constant-import';
    case Inheritance = 'inheritance';
    case Implementation = 'implementation';
    case TraitUse = 'trait-use';
    case Attribute = 'attribute';
    case TypeReference = 'type-reference';
    case Instantiation = 'instantiation';
    case StaticReference = 'static-reference';
    case FunctionCall = 'function-call';
    case ConstantReference = 'constant-reference';
    case Include = 'include';
    case IncludeOnce = 'include-once';
    case Require = 'require';
    case RequireOnce = 'require-once';
    case ComposerFiles = 'composer-files';
    case DynamicCode = 'dynamic-code';
    case Declaration = 'declaration';
    case IgnoreDirective = 'ignore-directive';
}
