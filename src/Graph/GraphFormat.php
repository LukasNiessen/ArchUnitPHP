<?php

declare(strict_types=1);

namespace ArchUnitPHP\Graph;

enum GraphFormat: string
{
    case Dot = 'dot';
    case Mermaid = 'mermaid';
    case D2 = 'd2';
    case Csv = 'csv';
    case Json = 'json';
    case Html = 'html';
}
