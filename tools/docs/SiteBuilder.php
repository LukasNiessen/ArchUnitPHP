<?php

declare(strict_types=1);

namespace ArchUnitPHP\Tools\Documentation;

use DOMDocument;
use League\CommonMark\Environment\Environment;
use League\CommonMark\Event\DocumentParsedEvent;
use League\CommonMark\Extension\CommonMark\CommonMarkCoreExtension;
use League\CommonMark\Extension\CommonMark\Node\Block\FencedCode;
use League\CommonMark\Extension\CommonMark\Node\Inline\Link;
use League\CommonMark\Extension\GithubFlavoredMarkdownExtension;
use League\CommonMark\Extension\HeadingPermalink\HeadingPermalinkExtension;
use League\CommonMark\MarkdownConverter;
use RecursiveDirectoryIterator;
use RecursiveIteratorIterator;
use ReflectionClass;
use ReflectionMethod;
use ReflectionParameter;
use RuntimeException;
use SplFileInfo;

final readonly class SiteBuilder
{
    /** @param list<string> $releases */
    public function __construct(
        private string $root,
        private string $output,
        private string $version,
        private array $releases = [],
    ) {
        foreach ([$version, ...$releases] as $label) {
            if ($label !== 'preview' && preg_match('/\Av\d+\.\d+\.\d+(?:-[a-zA-Z0-9.-]+)?\z/', $label) !== 1) {
                throw new RuntimeException('Invalid documentation version: ' . $label);
            }
        }
    }

    public function build(): void
    {
        $sources = [
            'README.md' => 'index.html',
            'AGENTS.md' => 'contributing.html',
            'CHANGELOG.md' => 'changelog.html',
        ];
        foreach (glob($this->root . '/docs/*.md') ?: [] as $path) {
            $name = basename($path, '.md');
            $sources['docs/' . $name . '.md'] = $name . '.html';
        }
        ksort($sources, SORT_STRING);
        $navigation = ['index.html' => 'Getting started', 'api.html' => 'API reference'];
        $markdown = [];
        foreach ($sources as $path => $page) {
            $markdown[$path] = $this->read($this->root . '/' . $path);
            if (preg_match('/^# (.+)$/m', $markdown[$path], $title) !== 1) {
                throw new RuntimeException('Missing page title in ' . $path);
            }
            $navigation[$page] ??= $title[1];
        }
        if ($this->version === 'preview') {
            $navigation['versions.html'] = 'Versions';
        }

        $pages = [];
        foreach ($sources as $path => $page) {
            $pages[$page] = $this->layout($page, $navigation, $this->markdown($path, $markdown[$path], $sources));
        }
        $pages['api.html'] = $this->layout('api.html', $navigation, $this->api());
        if ($this->version === 'preview') {
            $versions = '<h1>Documentation versions</h1><p>The preview follows the main branch.</p>';
            if ($this->releases === []) {
                $versions .= '<p>No versioned release has been published yet.</p>';
            }
            foreach ($this->releases as $release) {
                $versions .= '<p><a href="versions/' . self::escape($release) . '/index.html">'
                    . self::escape($release) . '</a></p>';
            }
            $pages['versions.html'] = $this->layout('versions.html', $navigation, $versions);
        }
        foreach ($pages as $page => $html) {
            $this->write($page, $html);
        }
        $this->write('style.css', $this->read(__DIR__ . '/style.css'));
        $this->write('.nojekyll', '');
        $this->validateLinks($pages);
    }

    /** @param array<string, string> $sources */
    private function markdown(string $source, string $text, array $sources): string
    {
        $environment = new Environment([
            'html_input' => 'strip',
            'allow_unsafe_links' => false,
            'heading_permalink' => ['id_prefix' => '', 'fragment_prefix' => '', 'apply_id_to_heading' => true],
        ]);
        $environment->addExtension(new CommonMarkCoreExtension());
        $environment->addExtension(new GithubFlavoredMarkdownExtension());
        $environment->addExtension(new HeadingPermalinkExtension());
        $environment->addEventListener(DocumentParsedEvent::class, function (DocumentParsedEvent $event) use (
            $source,
            $sources,
        ): void {
            $walker = $event->getDocument()->walker();
            while (($visit = $walker->next()) !== null) {
                if (!$visit->isEntering()) {
                    continue;
                }
                $node = $visit->getNode();
                if ($node instanceof Link) {
                    $node->setUrl($this->link($source, $node->getUrl(), $sources));
                } elseif ($node instanceof FencedCode && ($node->getInfoWords()[0] ?? '') === 'php') {
                    $code = $node->getLiteral();
                    $php = str_starts_with($code, '<?php') ? $code : "<?php\n" . $code;
                    if (trim($code) === '' || token_get_all($php, TOKEN_PARSE) === []) {
                        throw new RuntimeException('Empty PHP example in ' . $source);
                    }
                }
            }
        });

        return (string) (new MarkdownConverter($environment))->convert($text);
    }

    /** @param array<string, string> $sources */
    private function link(string $source, string $url, array $sources): string
    {
        if (preg_match('~\A(?:https?://|mailto:)~i', $url) === 1 || str_starts_with($url, '#')) {
            return $url;
        }
        $parts = explode('#', $url, 2);
        $path = $parts[0];
        $fragment = $parts[1] ?? null;
        $segments = [];
        foreach (explode('/', dirname($source) . '/' . rawurldecode($path)) as $segment) {
            if ($segment === '..') {
                if (array_pop($segments) === null) {
                    throw new RuntimeException('Link escapes the documentation root in ' . $source . ': ' . $url);
                }
            } elseif ($segment !== '.' && $segment !== '') {
                $segments[] = $segment;
            }
        }
        $target = $sources[implode('/', $segments)]
            ?? throw new RuntimeException('Broken documentation link in ' . $source . ': ' . $url);

        return $target . ($fragment === null ? '' : '#' . $fragment);
    }

    private function api(): string
    {
        $classes = [];
        $files = new RecursiveIteratorIterator(new RecursiveDirectoryIterator($this->root . '/src'));
        foreach ($files as $file) {
            if (!$file instanceof SplFileInfo || !$file->isFile() || $file->getExtension() !== 'php') {
                continue;
            }
            $relative = substr(str_replace('\\', '/', $file->getPathname()), strlen($this->root . '/src/'));
            $name = 'ArchUnitPHP\\' . str_replace('/', '\\', substr($relative, 0, -4));
            if (class_exists($name) || interface_exists($name) || trait_exists($name)) {
                $reflection = new ReflectionClass($name);
                if (!str_contains($reflection->getDocComment() ?: '', '@internal')) {
                    $classes[$name] = $reflection;
                }
            }
        }
        ksort($classes, SORT_STRING);
        $html = '<h1>API reference</h1><p>Public library declarations and callable signatures in this version. '
            . 'See the guides for behavior and examples.</p><ul class="api-index">';
        foreach ($classes as $name => $class) {
            $id = str_replace('\\', '-', $name);
            $html .= '<li><a href="#' . self::escape($id) . '">' . self::escape($name) . '</a></li>';
        }
        $html .= '</ul>';
        foreach ($classes as $name => $class) {
            $html .= '<section class="api-entry"><h2 id="' . self::escape(str_replace('\\', '-', $name)) . '">'
                . self::escape($name) . '</h2><pre><code>' . self::escape($this->declaration($class))
                . '</code></pre></section>';
        }

        return $html;
    }

    /** @param ReflectionClass<object> $class */
    private function declaration(ReflectionClass $class): string
    {
        $kind = match (true) {
            $class->isEnum() => 'enum',
            $class->isInterface() => 'interface',
            $class->isTrait() => 'trait',
            default => 'class',
        };
        $lines = [$kind . ' ' . $class->getShortName(), '{'];
        $constants = $class->getReflectionConstants();
        usort($constants, static fn ($a, $b): int => strcmp($a->getName(), $b->getName()));
        foreach ($constants as $constant) {
            if ($constant->isPublic()) {
                $lines[] = '    ' . ($constant->isEnumCase() ? 'case ' : 'const ') . $constant->getName() . ';';
            }
        }
        $properties = $class->getProperties(\ReflectionProperty::IS_PUBLIC);
        usort($properties, static fn ($a, $b): int => strcmp($a->getName(), $b->getName()));
        foreach ($properties as $property) {
            $type = $property->getType();
            $lines[] = '    public ' . ($type === null ? '' : $type . ' ') . '$' . $property->getName() . ';';
        }
        $methods = $class->getMethods(ReflectionMethod::IS_PUBLIC);
        usort(
            $methods,
            static fn (ReflectionMethod $a, ReflectionMethod $b): int => strcmp($a->getName(), $b->getName()),
        );
        foreach ($methods as $method) {
            if (str_contains($method->getDocComment() ?: '', '@internal')) {
                continue;
            }
            $parameters = array_map($this->parameter(...), $method->getParameters());
            $result = $method->getReturnType();
            $lines[] = '    public ' . ($method->isStatic() ? 'static ' : '') . 'function ' . $method->getName()
                . '(' . implode(', ', $parameters) . ')' . ($result === null ? '' : ': ' . $result) . ';';
        }
        $lines[] = '}';

        return implode("\n", $lines);
    }

    private function parameter(ReflectionParameter $parameter): string
    {
        $type = $parameter->getType();
        $signature = ($type === null ? '' : $type . ' ') . ($parameter->isPassedByReference() ? '&' : '')
            . ($parameter->isVariadic() ? '...' : '') . '$' . $parameter->getName();
        if (!$parameter->isDefaultValueAvailable()) {
            return $signature;
        }
        $constant = $parameter->getDefaultValueConstantName();
        $value = $parameter->getDefaultValue();

        return $signature . ' = ' . ($constant ?? (is_object($value) ? '…' : var_export($value, true)));
    }

    /** @param array<string, string> $navigation */
    private function layout(string $page, array $navigation, string $body): string
    {
        $nav = '';
        foreach ($navigation as $link => $label) {
            $nav .= '<a' . ($link === $page ? ' aria-current="page"' : '') . ' href="' . self::escape($link) . '">'
                . self::escape($label) . '</a>';
        }
        $version = $this->version === 'preview' ? 'Development preview · main' : $this->version;

        return '<!doctype html>' . "\n" . '<html lang="en"><head><meta charset="utf-8">'
            . '<meta name="viewport" content="width=device-width, initial-scale=1">'
            . '<title>' . self::escape($navigation[$page]) . ' | ArchUnitPHP</title>'
            . '<link rel="stylesheet" href="style.css"></head><body><header><a href="index.html">ArchUnitPHP</a>'
            . '<span>' . self::escape($version) . '</span>'
            . '<a href="https://github.com/LukasNiessen/ArchUnitPHP">GitHub</a>'
            . '</header><div class="layout"><nav aria-label="Documentation">' . $nav . '</nav><main>'
            . $body . '</main></div></body></html>' . "\n";
    }

    /** @param array<string, string> $pages */
    private function validateLinks(array $pages): void
    {
        $ids = [];
        $links = [];
        foreach ($pages as $page => $html) {
            $document = new DOMDocument();
            if (!$document->loadHTML($html, LIBXML_NONET | LIBXML_NOERROR | LIBXML_NOWARNING)) {
                throw new RuntimeException('Invalid HTML: ' . $page);
            }
            foreach ($document->getElementsByTagName('*') as $element) {
                if ($element->hasAttribute('id')) {
                    $ids[$page][$element->getAttribute('id')] = true;
                }
                if ($element->hasAttribute('href')) {
                    $links[$page][] = $element->getAttribute('href');
                }
            }
        }
        foreach ($links as $page => $urls) {
            foreach ($urls as $url) {
                if (preg_match('~\A(?:https?://|mailto:)~i', $url) === 1) {
                    continue;
                }
                $parts = explode('#', $url, 2);
                $target = $parts[0] === '' ? $page : $parts[0];
                $fragment = $parts[1] ?? null;
                if (
                    !is_file($this->output . '/' . $target)
                    || ($fragment !== null && !isset($ids[$target][rawurldecode($fragment)]))
                ) {
                    throw new RuntimeException('Broken rendered link in ' . $page . ': ' . $url);
                }
            }
        }
    }

    private function read(string $path): string
    {
        $content = file_get_contents($path);
        if ($content === false) {
            throw new RuntimeException('Cannot read ' . $path);
        }

        return str_replace("\r\n", "\n", $content);
    }

    private function write(string $page, string $content): void
    {
        if (!is_dir($this->output) && !mkdir($this->output, recursive: true)) {
            throw new RuntimeException('Cannot create documentation output directory.');
        }
        if (file_put_contents($this->output . '/' . $page, $content) === false) {
            throw new RuntimeException('Cannot write documentation page: ' . $page);
        }
    }

    private static function escape(string $text): string
    {
        return htmlspecialchars($text, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
    }
}
