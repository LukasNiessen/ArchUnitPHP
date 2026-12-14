<?php

declare(strict_types=1);

namespace ArchUnitPHP\Tests\Unit\Common\Error;

use ArchUnitPHP\Common\Error\SourceError;
use ArchUnitPHP\Common\Error\TechnicalError;
use ArchUnitPHP\Common\Error\UserError;
use PHPUnit\Framework\TestCase;
use RuntimeException;

final class ErrorTest extends TestCase
{
    public function testSourceErrorsKeepSafeContextAndChainTheCause(): void
    {
        $cause = new RuntimeException('Failed to read C:\\Users\\developer\\checkout\\src\\Model.php');
        $error = new SourceError('Cannot read PHP source.', 'src\\Model.php', $cause);

        self::assertInstanceOf(TechnicalError::class, $error);
        self::assertSame('Cannot read PHP source.', $error->getMessage());
        self::assertSame('src/Model.php', $error->sourcePath);
        self::assertSame($cause, $error->getPrevious());
    }

    public function testRejectsAbsoluteErrorContext(): void
    {
        $this->expectException(UserError::class);
        $this->expectExceptionMessage('Expected a project-relative UTF-8 file path');

        new SourceError('Cannot read PHP source.', 'C:\\Users\\developer\\src\\Model.php');
    }
}
