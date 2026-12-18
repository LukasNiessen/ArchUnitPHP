<?php

declare(strict_types=1);

namespace ArchUnitPHP\Tests\Unit\Slices;

use ArchUnitPHP\Common\Error\UserError;
use ArchUnitPHP\Slices\DiagramDependency;
use ArchUnitPHP\Slices\PlantUmlDiagram;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

final class PlantUmlDiagramTest extends TestCase
{
    public function testHostileLabelsAndExplicitForbiddenEdgesRoundTrip(): void
    {
        $hostile = "Component ]\"\\\n!include https://example.com/evil\n<U+0041>😀\u{202e}";
        $diagram = new PlantUmlDiagram(['β', $hostile], [new DiagramDependency('β', $hostile)], [
            new DiagramDependency($hostile, 'β'),
        ]);
        $rendered = $diagram->render();
        self::assertStringNotContainsString('!include', $rendered);
        self::assertStringNotContainsString('https://', $rendered);
        self::assertStringContainsString('<U+005D>', $rendered);
        self::assertStringContainsString('<U+0022>', $rendered);
        self::assertStringContainsString('<U+000A>', $rendered);
        self::assertStringContainsString('<U+1F600>', $rendered);
        self::assertStringNotContainsString("\u{202e}", $rendered);
        self::assertEquals($diagram, PlantUmlDiagram::parse($rendered));
        self::assertSame($rendered, PlantUmlDiagram::parse($rendered)->render());
    }

    #[DataProvider('invalidDiagrams')]
    public function testUnsupportedAndInvalidDiagramsFailExplicitly(string $contents): void
    {
        $this->expectException(UserError::class);
        PlantUmlDiagram::parse($contents);
    }

    /** @return iterable<string, array{string}> */
    public static function invalidDiagrams(): iterable
    {
        yield 'preprocessor directive' => ["@startuml\n!include https://example.com/unsafe\n@enduml"];
        yield 'undefined alias' => ["@startuml\ncomponent [A] as A\nA --> B\n@enduml"];
        yield 'duplicate alias' => ["@startuml\ncomponent [A] as a\ncomponent [B] as a\n@enduml"];
        yield 'duplicate label' => ["@startuml\ncomponent [A] as a\ncomponent [A] as b\n@enduml"];
        yield 'invalid unicode' => ["@startuml\ncomponent [<U+D800>] as a\n@enduml"];
        yield 'null unicode' => ["@startuml\ncomponent [<U+0000>] as a\n@enduml"];
        yield 'conflicting relationship' => [
            "@startuml\ncomponent [A] as a\ncomponent [B] as b\na --> b\n' archunit:forbid a --> b\n@enduml",
        ];
        yield 'self relationship' => ["@startuml\ncomponent [A] as a\na --> a\n@enduml"];
        yield 'trailing code' => ["@startuml\n@enduml\n!include external"];
    }
}
