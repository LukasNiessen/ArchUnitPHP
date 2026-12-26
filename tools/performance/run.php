<?php

declare(strict_types=1);

use ArchUnitPHP\ArchUnit;
use ArchUnitPHP\Tools\Performance\Budget;
use ArchUnitPHP\Tools\Performance\Fixture;
use ArchUnitPHP\Tools\Performance\Profile;

require dirname(__DIR__, 2) . '/vendor/autoload.php';

$check = ($argv[1] ?? '') === '--check';
$results = ['php' => PHP_VERSION, 'os' => PHP_OS_FAMILY, 'projects' => []];
$errors = [];
foreach (Fixture::SIZES as $size => $groups) {
    $project = new Fixture();
    try {
        $project->generate($groups);
        $samples = ['cold' => [], 'warm' => []];
        for ($round = 0; $round < 3; $round++) {
            $rule = ArchUnit::files($project->root)->inFolder('src/Domain')
                ->shouldNot()->dependOnFiles()->inFolder('src/Infrastructure');
            $samples['cold'][] = Profile::measure($rule, cold: true);
            $samples['warm'][] = Profile::measure($rule);
            unset($rule);
        }
        foreach ($samples as $phase => $runs) {
            $summary = Budget::summarize($size, $phase, $runs, $check);
            $results['projects'][$size][$phase] = [
                ...$summary,
                'limits' => Budget::forProject($size, PHP_OS_FAMILY),
                'runs' => $runs,
            ];
            array_push($errors, ...$summary['errors']);
            printf(
                "%s %s %.3f ms median, %.2f MiB peak, %d files parsed, %d edges, %d cache hits\n",
                $size,
                $phase,
                $summary['medianMs'],
                $summary['peakBytes'] / 1048576,
                $runs[0]['parsedFiles'],
                $runs[0]['edges'],
                $runs[0]['cacheHits'],
            );
        }
    } finally {
        $project->close();
    }
}

$directory = dirname(__DIR__, 2) . '/build';
if (!is_dir($directory) && !mkdir($directory)) {
    throw new RuntimeException('Cannot create performance report directory.');
}
$json = json_encode($results, JSON_PRETTY_PRINT | JSON_THROW_ON_ERROR);
if (file_put_contents($directory . '/performance.json', $json . "\n") === false) {
    throw new RuntimeException('Cannot write the performance report.');
}
if ($errors !== []) {
    fwrite(STDERR, implode("\n", $errors) . "\n");
    exit(1);
}
