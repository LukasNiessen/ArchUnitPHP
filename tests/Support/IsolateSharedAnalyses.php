<?php

declare(strict_types=1);

namespace ArchUnitPHP\Tests\Support;

use ArchUnitPHP\Common\Extraction\GraphCache;
use PHPUnit\Event\Test\PreparationStarted;
use PHPUnit\Event\Test\PreparationStartedSubscriber;
use PHPUnit\Runner\Extension\Extension;
use PHPUnit\Runner\Extension\Facade;
use PHPUnit\Runner\Extension\ParameterCollection;
use PHPUnit\TextUI\Configuration\Configuration;

/** Starts every test without analyses shared by earlier tests, so cache expectations never depend on order. */
final class IsolateSharedAnalyses implements Extension, PreparationStartedSubscriber
{
    public function bootstrap(Configuration $configuration, Facade $facade, ParameterCollection $parameters): void
    {
        $facade->registerSubscriber($this);
    }

    public function notify(PreparationStarted $event): void
    {
        GraphCache::clearShared();
    }
}
