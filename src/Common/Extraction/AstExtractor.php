<?php

declare(strict_types=1);

namespace ArchUnitPHP\Common\Extraction;

use ArchUnitPHP\Common\Error\SourceError;
use ArchUnitPHP\Common\Source\ProjectRelativePath;
use PhpParser\Error;
use PhpParser\NodeTraverser;
use PhpParser\NodeVisitor\NameResolver;
use PhpParser\Parser;
use PhpParser\ParserFactory;

/** @internal */
final readonly class AstExtractor
{
    private Parser $parser;

    public function __construct()
    {
        $this->parser = (new ParserFactory())->createForNewestSupportedVersion();
    }

    public function extract(string $path, string $source): FileFacts
    {
        $file = (new ProjectRelativePath($path))->value;
        $collector = new AstFactsCollector($file);
        $cohesion = new CohesionFactsCollector();
        $traverser = new NodeTraverser(new NameResolver(options: ['replaceNodes' => false]), $collector, $cohesion);

        try {
            $nodes = $this->parser->parse($source);
            if ($nodes === null) {
                throw new SourceError('Cannot parse PHP source.', $file);
            }

            $traverser->traverse($nodes);
        } catch (Error $error) {
            $line = $error->getStartLine();
            throw new SourceError('Cannot analyze PHP syntax.', $file, $error, $line > 0 ? $line : null);
        }

        return IgnoreDirectives::apply($file, $collector->facts($cohesion->facts()), $this->parser->getTokens());
    }
}
