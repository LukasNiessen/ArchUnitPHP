<?php

declare(strict_types=1);

namespace ArchUnitPHP;

use ArchUnitPHP\Common\Extraction\AnalysisOptions;
use ArchUnitPHP\Common\Extraction\ProjectContext;
use ArchUnitPHP\Files\FileSelection;

final class ArchUnit
{
    public static function projectFiles(?string $location = null, ?AnalysisOptions $options = null): FileSelection
    {
        return FileSelection::forProject(new ProjectContext($location, $options));
    }

    public static function files(?string $location = null, ?AnalysisOptions $options = null): FileSelection
    {
        return self::projectFiles($location, $options);
    }
}
