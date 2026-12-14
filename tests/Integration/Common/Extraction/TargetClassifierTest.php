<?php

declare(strict_types=1);

namespace ArchUnitPHP\Tests\Integration\Common\Extraction;

use ArchUnitPHP\Common\Extraction\AstExtractor;
use ArchUnitPHP\Common\Extraction\IncludeResolver;
use ArchUnitPHP\Common\Extraction\InstalledPackages;
use ArchUnitPHP\Common\Extraction\PlatformSymbols;
use ArchUnitPHP\Common\Extraction\SymbolResolver;
use ArchUnitPHP\Common\Extraction\TargetClassifier;
use ArchUnitPHP\Common\Projection\TargetKind;
use ArchUnitPHP\Common\Source\ProjectLocator;
use PHPUnit\Framework\TestCase;

final class TargetClassifierTest extends TestCase
{
    public function testClassifiesKnownAndUnknownTargetsWithoutLoadingPhp(): void
    {
        $root = dirname(__DIR__, 3) . '/Fixtures/Targets';
        $project = (new ProjectLocator())->locate($root);
        $extractor = new AstExtractor();
        $facts = [];
        foreach ($project->paths() as $path) {
            $facts[$path] = $extractor->extract($path, $project->read($path));
        }

        $resolver = new SymbolResolver($facts);
        $classifier = new TargetClassifier(PlatformSymbols::fromRuntime(), new InstalledPackages($project, $extractor));
        $actual = [];
        foreach ($facts['src/Consumer.php']->references as $reference) {
            $target = $classifier->symbol($resolver->resolve($reference));
            $actual[$reference->name] = [$target->kind, $target->identity, $target->symbol];
        }

        self::assertSame([
            'Vendor\\Library\\Client' => [TargetKind::ComposerPackage, 'example/library', 'Vendor\\Library\\Client'],
            'Fixture\\Targets\\Local' => [TargetKind::InternalFile, 'src/Local.php', 'Fixture\\Targets\\Local'],
            'Vendor\\Library\\Generated' => [
                TargetKind::Unresolved, 'Vendor\\Library\\Generated', 'Vendor\\Library\\Generated',
            ],
            'Missing\\Package\\Client' => [
                TargetKind::Unresolved, 'Missing\\Package\\Client', 'Missing\\Package\\Client',
            ],
            'DateTimeImmutable' => [TargetKind::ExtensionSymbol, 'ext-date', 'DateTimeImmutable'],
            'Fixture\\Targets\\strlen' => [TargetKind::PlatformSymbol, 'php', 'strlen'],
            'Vendor\\tools' => [TargetKind::ComposerPackage, 'example/library', 'Vendor\\tools'],
        ], $actual);

        $includes = new IncludeResolver($project);
        $external = $classifier->include($includes->resolve($facts['src/Consumer.php']->includes[0]));
        self::assertSame(TargetKind::ComposerPackage, $external->kind);
        self::assertSame('example/library', $external->identity);
        self::assertSame('vendor/example/library/bootstrap.php', $external->symbol);
        $resource = $classifier->include($includes->resolve($facts['src/Consumer.php']->includes[1]));
        self::assertSame(TargetKind::Resource, $resource->kind);
        self::assertSame('https://example.invalid/library.php', $resource->identity);
    }
}
