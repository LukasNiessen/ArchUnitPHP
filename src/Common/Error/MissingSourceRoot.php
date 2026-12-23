<?php

declare(strict_types=1);

namespace ArchUnitPHP\Common\Error;

use ArchUnitPHP\Common\Source\ProjectRelativePath;

final class MissingSourceRoot extends SourceError
{
    public readonly ?string $manifestPath;

    /** @param 'autoload'|'autoload-dev'|'sourceRoots' $section */
    public function __construct(string $path, public readonly string $section, string $packageRoot = '')
    {
        $prefix = $packageRoot === '' ? '' : (new ProjectRelativePath($packageRoot))->value . '/';
        $this->manifestPath = $section === 'sourceRoots' ? null : $prefix . 'composer.json';
        $location = $this->manifestPath === null ? '' : ' in ' . self::quote($this->manifestPath);
        $hint = $section === 'autoload-dev'
            ? ' Restore the development files or use new AnalysisOptions(includeDev: false) for production only.'
            : '';
        $relative = (new ProjectRelativePath($prefix . $path))->value;
        parent::__construct(
            'Missing source path ' . self::quote($relative) . ' selected by ' . $section . $location . '.' . $hint,
            $relative,
        );
    }

    private static function quote(string $path): string
    {
        return json_encode($path, JSON_THROW_ON_ERROR | JSON_UNESCAPED_SLASHES);
    }
}
