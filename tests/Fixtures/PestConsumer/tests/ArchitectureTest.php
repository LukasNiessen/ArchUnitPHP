<?php

declare(strict_types=1);

use ArchUnitPHP\ArchUnit;
use ArchUnitPHP\Testing\PHPUnit\ArchitectureConstraint;
use PHPUnit\Framework\ExpectationFailedException;

test('a Pest expectation calls the native architecture constraint', function (): void {
    $files = ArchUnit::projectFiles(dirname(__DIR__) . '/subject')->inFolder('src/Api');
    $rule = $files->shouldNot()->dependOnFiles()->inFolder('src/Infrastructure');

    expect($rule)->toMatchConstraint(new ArchitectureConstraint(expectPassing: false));
    expect($files->should()->dependOnFiles()->inFolder('src/Infrastructure'))
        ->toMatchConstraint(new ArchitectureConstraint());
    expect(static fn () => expect($rule)->toMatchConstraint(new ArchitectureConstraint()))
        ->toThrow(ExpectationFailedException::class, 'src/Api/Handler.php:7');
});
