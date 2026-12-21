<?php

declare(strict_types=1);

namespace ArchUnitPHP\Tests\Unit\Performance;

use ArchUnitPHP\Tools\Performance\Budget;
use PHPUnit\Framework\TestCase;

final class BudgetTest extends TestCase
{
    public function testMedianToleratesAnOutlierAndExactLimitsPass(): void
    {
        $limits = Budget::forProject('small', PHP_OS_FAMILY);
        $run = [
            'files' => 32, 'parsedFiles' => 32, 'edges' => 92, 'projectedEdges' => 60,
            'cacheHits' => 0, 'cacheMisses' => 1,
            'wallMs' => $limits['cold'], 'peakBytes' => $limits['peakMiB'] * 1048576,
        ];
        $slow = [...$run, 'wallMs' => $limits['cold'] + 1];
        $good = Budget::summarize('small', 'cold', [$slow, $run, $run], true);
        self::assertSame($limits['cold'], $good['medianMs']);
        self::assertSame([], $good['errors']);
        $large = [...$run, 'peakBytes' => $run['peakBytes'] + 1];
        $bad = Budget::summarize('small', 'cold', [$slow, $large, $slow], true);
        self::assertCount(2, $bad['errors']);
        self::assertStringContainsString('median', $bad['errors'][0]);
        self::assertStringContainsString('peak', $bad['errors'][1]);
    }

    public function testProfileModeStillRejectsWarmReparsingOrMissingEvidence(): void
    {
        $run = [
            'files' => 32, 'parsedFiles' => 0, 'edges' => 92, 'projectedEdges' => 60,
            'cacheHits' => 1, 'cacheMisses' => 0, 'wallMs' => 99999, 'peakBytes' => 100000000,
        ];
        $broken = [...$run, 'parsedFiles' => 32, 'cacheHits' => 0, 'edges' => 91];
        $summary = Budget::summarize('small', 'warm', [$run, $broken, $run], false);
        self::assertCount(3, $summary['errors']);
        self::assertStringContainsString('parsedFiles', $summary['errors'][0]);
        self::assertStringContainsString('edges', $summary['errors'][1]);
        self::assertStringContainsString('cacheHits', $summary['errors'][2]);
    }
}
