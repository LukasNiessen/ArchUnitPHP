<?php

declare(strict_types=1);

namespace ArchUnitPHP\Tools\Performance;

use InvalidArgumentException;

final class Budget
{
    /** @return array{cold: int, warm: int, peakMiB: int} */
    public static function forProject(string $size, string $platform): array
    {
        $windows = $platform === 'Windows';

        return match ($size) {
            'small' => ['cold' => $windows ? 250 : 100, 'warm' => $windows ? 100 : 15, 'peakMiB' => 12],
            'medium' => ['cold' => $windows ? 2500 : 600, 'warm' => $windows ? 800 : 75, 'peakMiB' => 20],
            'large' => ['cold' => $windows ? 10000 : 3000, 'warm' => $windows ? 3500 : 350, 'peakMiB' => 48],
            default => throw new InvalidArgumentException('Unknown benchmark size.'),
        };
    }

    /**
     * @param list<array<string, int|float>> $runs
     * @return array{medianMs: float|int, peakBytes: float|int, errors: list<string>}
     */
    public static function summarize(string $size, string $phase, array $runs, bool $checkLimits): array
    {
        $limits = self::forProject($size, PHP_OS_FAMILY);
        if (count($runs) !== 3 || !in_array($phase, ['cold', 'warm'], true)) {
            throw new InvalidArgumentException('Expected three cold or three warm measurements.');
        }
        $groups = Fixture::SIZES[$size];
        $expected = [
            'files' => 3 * $groups + 2,
            'parsedFiles' => $phase === 'cold' ? 3 * $groups + 2 : 0,
            'edges' => 9 * $groups + 2,
            'projectedEdges' => 6 * $groups,
            'cacheHits' => $phase === 'warm' ? 1 : 0,
            'cacheMisses' => $phase === 'cold' ? 1 : 0,
        ];
        $errors = [];
        $times = [];
        $peak = 0;
        foreach ($runs as $index => $run) {
            foreach ($expected as $key => $value) {
                if ($run[$key] !== $value) {
                    $errors[] = "$size $phase sample $index expected $key=$value, got " . $run[$key];
                }
            }
            $times[] = $run['wallMs'];
            $peak = max($peak, $run['peakBytes']);
        }
        sort($times, SORT_NUMERIC);
        $median = $times[1];
        if ($checkLimits && $median > $limits[$phase]) {
            $errors[] = "$size $phase median $median ms exceeds " . $limits[$phase] . ' ms.';
        }
        if ($checkLimits && $peak > $limits['peakMiB'] * 1048576) {
            $errors[] = "$size $phase peak $peak bytes exceeds " . $limits['peakMiB'] . ' MiB.';
        }

        return ['medianMs' => $median, 'peakBytes' => $peak, 'errors' => $errors];
    }
}
