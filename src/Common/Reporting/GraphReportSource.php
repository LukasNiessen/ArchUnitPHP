<?php

declare(strict_types=1);

namespace ArchUnitPHP\Common\Reporting;

use ArchUnitPHP\Common\FluentApi\CheckOptions;

interface GraphReportSource
{
    public function reportData(?CheckOptions $options = null): GraphReportData;
}
