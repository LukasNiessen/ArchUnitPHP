<?php

namespace FixtureNS\Api\Nested {
    use FixtureNS\Domain\Model as Entity;
    use function FixtureNS\Domain\countModels as total;

    function build(): Entity
    {
        total();
        return new Entity();
    }

    function globals(): int
    {
        return \globalCount();
    }

    require __DIR__ . '/OnlyNamespace.php';
}

namespace FixtureNS\Domain {
    class Model
    {
    }

    function countModels(): int
    {
        return 1;
    }

    function reverse(): Model
    {
        return \FixtureNS\Api\Nested\build();
    }
}

namespace {
    function globalCount(): int
    {
        return 2;
    }
}
