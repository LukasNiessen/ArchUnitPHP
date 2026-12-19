<?php

declare(strict_types=1);

namespace ArchUnitPHP\Common\Logging;

enum LogLevel: int
{
    case Debug = 10;
    case Info = 20;
    case Warning = 30;
    case Error = 40;
}
