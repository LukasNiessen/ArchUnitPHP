<?php

declare(strict_types=1);

namespace ArchUnitPHP\Tests\Integration\Performance;

use ArchUnitPHP\ArchUnit;
use ArchUnitPHP\Testing\ArchAssert;
use ArchUnitPHP\Tools\Performance\Budget;
use ArchUnitPHP\Tools\Performance\Fixture;
use ArchUnitPHP\Tools\Performance\Profile;
use PHPUnit\Framework\TestCase;

final class ProfileTest extends TestCase
{
    public function testGeneratedDependenciesAndCacheAreMeasuredThroughTheFileRule(): void
    {
        $fixture = new Fixture();
        try {
            $fixture->generate(Fixture::SIZES['small']);
            $files = ArchUnit::files($fixture->root)->inFolder('src/Domain');
            $rule = $files->shouldNot()->dependOnFiles()->inFolder('src/Infrastructure');
            $cold = Profile::measure($rule, cold: true);
            $warm = Profile::measure($rule);
            self::assertSame([], Budget::summarize('small', 'cold', [$cold, $cold, $cold], false)['errors']);
            self::assertSame([], Budget::summarize('small', 'warm', [$warm, $warm, $warm], false)['errors']);
            self::assertGreaterThan(0, $cold['peakBytes']);
            self::assertSame(0.0, $warm['parseMs']);
            self::assertSame(0.0, $warm['resolutionMs']);

            // A later round builds a new entry point for the same project, which must still be cold.
            $again = ArchUnit::files($fixture->root)->inFolder('src/Domain')
                ->shouldNot()->dependOnFiles()->inFolder('src/Infrastructure');
            self::assertSame(1, Profile::measure($again)['cacheHits']);
            $cold = Profile::measure($again, cold: true);
            self::assertSame([], Budget::summarize('small', 'cold', [$cold, $cold, $cold], false)['errors']);
            ArchAssert::fails($files->shouldNot()->dependOnFiles()->inFolder('legacy'));
        } finally {
            $fixture->close();
        }
    }
}
