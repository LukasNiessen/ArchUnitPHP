<?php

declare(strict_types=1);

namespace ArchUnitPHP;

use ArchUnitPHP\Common\Extraction\AnalysisOptions;
use ArchUnitPHP\Common\Extraction\ProjectContext;
use ArchUnitPHP\Files\FileSelection;
use ArchUnitPHP\Graph\GraphQuery;
use ArchUnitPHP\Layers\LayerArchitecture;
use ArchUnitPHP\Metrics\MetricSelection;
use ArchUnitPHP\Namespaces\NamespaceSelection;
use ArchUnitPHP\Slices\SliceSourceStage;
use ArchUnitPHP\Types\TypeSelection;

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

    public static function projectTypes(?string $location = null, ?AnalysisOptions $options = null): TypeSelection
    {
        return TypeSelection::forProject(new ProjectContext($location, $options));
    }

    public static function types(?string $location = null, ?AnalysisOptions $options = null): TypeSelection
    {
        return self::projectTypes($location, $options);
    }

    public static function projectNamespaces(
        ?string $location = null,
        ?AnalysisOptions $options = null,
    ): NamespaceSelection {
        return NamespaceSelection::forProject(new ProjectContext($location, $options));
    }

    public static function namespaces(?string $location = null, ?AnalysisOptions $options = null): NamespaceSelection
    {
        return self::projectNamespaces($location, $options);
    }

    public static function layers(?string $location = null, ?AnalysisOptions $options = null): LayerArchitecture
    {
        return LayerArchitecture::forProject(new ProjectContext($location, $options));
    }

    public static function graph(?string $location = null, ?AnalysisOptions $options = null): GraphQuery
    {
        return GraphQuery::forProject(new ProjectContext($location, $options));
    }

    public static function slices(?string $location = null, ?AnalysisOptions $options = null): SliceSourceStage
    {
        return new SliceSourceStage(new ProjectContext($location, $options));
    }

    public static function metrics(?string $location = null, ?AnalysisOptions $options = null): MetricSelection
    {
        return MetricSelection::forContext(new ProjectContext($location, $options));
    }
}
