<?php

declare(strict_types=1);

namespace ArchUnitPHP\Tests\Integration\Architecture;

use ArchUnitPHP\ArchUnit;
use ArchUnitPHP\Common\Assertion\EmptyTestViolation;
use ArchUnitPHP\Common\Error\DiagnosticCode;
use ArchUnitPHP\Common\Extraction\AnalysisOptions;
use ArchUnitPHP\Common\FluentApi\Checkable;
use ArchUnitPHP\Common\FluentApi\CheckOptions;
use ArchUnitPHP\Common\FluentApi\ExtractionStrictness;
use ArchUnitPHP\Files\FileSelection;
use ArchUnitPHP\Testing\ViolationFormatter;
use PHPUnit\Framework\TestCase;

final class DogfoodTest extends TestCase
{
    private const DOMAINS = ['Files', 'Types', 'Namespaces', 'Layers', 'Slices', 'Graph', 'Metrics'];

    public function testTheLibraryObeysItsOwnArchitecture(): void
    {
        $files = $this->project(dirname(__DIR__, 3));
        $options = new CheckOptions(strictness: ExtractionStrictness::Permissive);
        foreach ($this->rules($files) as $name => $rule) {
            $violations = $rule->check($options);
            self::assertSame([], $violations, $name . PHP_EOL . ViolationFormatter::format($violations));
        }

        // Dynamic invocations are explicit callback boundaries; static symbol resolution must be complete.
        foreach ($files->project->analyze($options)->diagnostics as $diagnostic) {
            $allowed = $diagnostic->code === DiagnosticCode::DynamicCall
                || ($diagnostic->code === DiagnosticCode::DynamicClass
                    && $diagnostic->location->path === 'src/Common/Logging/CheckLog.php');
            self::assertTrue(
                $allowed,
                'Unexpected self-analysis diagnostic: ' . json_encode($diagnostic, JSON_THROW_ON_ERROR),
            );
        }
    }

    public function testEveryArchitectureRuleRejectsItsIntentionalNegativeControl(): void
    {
        $files = $this->project(dirname(__DIR__, 2) . '/Fixtures/DogfoodViolation');
        $options = new CheckOptions(strictness: ExtractionStrictness::Permissive);
        foreach ($this->rules($files) as $name => $rule) {
            $violations = $rule->check($options);
            self::assertNotEmpty($violations, 'Negative control unexpectedly passed: ' . $name);
            self::assertNotInstanceOf(EmptyTestViolation::class, $violations[0], $name);
        }
        self::assertSame([], $files->project->analyze($options)->diagnostics);
    }

    private function project(string $root): FileSelection
    {
        return ArchUnit::files($root, new AnalysisOptions(sourceRoots: ['src'], includeDev: false));
    }

    /** @return array<string, Checkable> */
    private function rules(FileSelection $files): array
    {
        $common = $files->inFolder('src/Common/**');
        $testing = $files->inFolder('src/Testing/**');
        $facade = $files->inFile('src/ArchUnit.php');
        $domainPaths = array_map(static fn (string $domain): string => 'src/' . $domain . '/**', self::DOMAINS);
        $rules = [
            'Common has no internal domain dependencies' => $common->should()->dependOnFiles()
                ->inFolder('src/Common/**'),
            'Common uses approved runtime and parser libraries' => $common->should()->dependOnExternalModules()
                ->matching('php', 'ext-*', 'nikic/php-parser'),
            'Domains use runtime and Common only' => $files->inFolder(...$domainPaths)
                ->should()->dependOnExternalModules()->matching('php', 'ext-*'),
            'Testing uses shared contracts and domain violation data' => $testing->should()->dependOnFiles()->inPath(
                'src/Testing/**',
                'src/Common/Assertion/**',
                'src/Common/Error/**',
                'src/Common/FluentApi/Checkable.php',
                'src/Common/FluentApi/CheckOptions.php',
                'src/Common/FluentApi/RuleMood.php',
                'src/Common/Projection/Edge.php',
                'src/Files/Assertion/**',
                'src/Layers/EmptyLayerViolation.php',
                'src/Metrics/MetricComparison.php',
                'src/Metrics/MetricViolation.php',
                'src/Slices/DiagramDifference.php',
                'src/Slices/DiagramViolation.php',
            ),
            'Testing uses the runtime and optional PHPUnit integration' => $testing->should()->dependOnExternalModules()
                ->matching('php', 'ext-*', 'phpunit/phpunit'),
            'No implementation imports the facade' => $files->inPath('src/**')->except('src/ArchUnit.php')
                ->shouldNot()->dependOnFiles()->inFile('src/ArchUnit.php'),
            'Facade delegates only to entry points and project configuration' => $facade->should()->dependOnFiles()
                ->inPath(
                    'src/Common/Extraction/AnalysisOptions.php',
                    'src/Common/Extraction/ProjectContext.php',
                    'src/Files/FileSelection.php',
                    'src/Types/TypeSelection.php',
                    'src/Namespaces/NamespaceSelection.php',
                    'src/Layers/LayerArchitecture.php',
                    'src/Slices/SliceSourceStage.php',
                    'src/Graph/GraphQuery.php',
                    'src/Metrics/MetricSelection.php',
                ),
            'Facade uses only runtime dependencies' => $facade->should()->dependOnExternalModules()
                ->matching('php', 'ext-*'),
        ];
        foreach ($domainPaths as $path) {
            $rules[$path . ' stays within its own domain and Common'] = $files->inFolder($path)
                ->should()->dependOnFiles()->inFolder($path, 'src/Common/**');
        }

        return $rules;
    }
}
