<?php

declare(strict_types=1);

namespace ArchUnitPHP\Slices;

enum DiagramDifference: string
{
    case MissingComponent = 'missing-component';
    case ExtraComponent = 'extra-component';
    case MissingDependency = 'missing-dependency';
    case ExtraDependency = 'extra-dependency';
    case ForbiddenDependency = 'forbidden-dependency';
    case UnexpectedAdherence = 'unexpected-adherence';
}
