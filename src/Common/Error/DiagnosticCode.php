<?php

declare(strict_types=1);

namespace ArchUnitPHP\Common\Error;

enum DiagnosticCode: string
{
    case UnresolvedSymbol = 'unresolved-symbol';
    case AmbiguousSymbol = 'ambiguous-symbol';
    case DuplicateDeclaration = 'duplicate-declaration';
    case ConditionalDeclaration = 'conditional-declaration';
    case CaseMismatch = 'case-mismatch';
    case DynamicClass = 'dynamic-class';
    case DynamicCall = 'dynamic-call';
    case DynamicCode = 'dynamic-code';
    case DynamicInclude = 'dynamic-include';
    case IncludeContext = 'include-context';
    case MissingInclude = 'missing-include';
    case IncludeOutsideProject = 'include-outside-project';
    case IncludeNotAnalyzed = 'include-not-analyzed';
    case InvalidIncludePath = 'invalid-include-path';
    case InvalidIgnoreDirective = 'invalid-ignore-directive';
    case InvalidArchignorePattern = 'invalid-archignore-pattern';
    case OrphanIgnoreDirective = 'orphan-ignore-directive';
    case AmbiguousIgnoreDirective = 'ambiguous-ignore-directive';
}
