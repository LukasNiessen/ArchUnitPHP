<?php

declare(strict_types=1);

namespace ArchUnitPHP\Metrics;

enum MetricScope: string
{
    case Project = 'project';
    case File = 'file';
    case NamespaceNode = 'namespace';
    case Type = 'type';
    case Package = 'package';
    case Slice = 'slice';
}
