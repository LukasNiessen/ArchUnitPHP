#Requires -Version 7.4

param([switch]$WithPest)

$ErrorActionPreference = 'Stop'
$PSNativeCommandUseErrorActionPreference = $true

$root = (Get-Item -LiteralPath (Join-Path $PSScriptRoot '../..')).FullName
$scratch = [IO.Directory]::CreateTempSubdirectory('archunitphp-').FullName

try {
    $package = Join-Path $scratch 'package'
    $consumer = Join-Path $scratch 'consumer'

    composer --working-dir="$root" archive --format=zip --file=archunitphp --dir="$scratch"
    Expand-Archive -LiteralPath (Join-Path $scratch 'archunitphp.zip') -DestinationPath $package

    foreach ($path in @('build', 'composer.lock', 'tests', 'tools', 'vendor')) {
        if (Test-Path -LiteralPath (Join-Path $package $path)) {
            throw "Unexpected development files in the Composer archive ($path)."
        }
    }

    Copy-Item -LiteralPath (Join-Path $root 'tests/Fixtures/Consumer') -Destination $consumer -Recurse
    composer --working-dir="$consumer" install --no-dev --no-interaction --no-plugins --no-scripts
    php (Join-Path $consumer 'smoke.php')

    if ($WithPest) {
        $pest = Join-Path $scratch 'pest'
        Copy-Item -LiteralPath (Join-Path $root 'tests/Fixtures/PestConsumer') -Destination $pest -Recurse
        Copy-Item -LiteralPath (Join-Path $root 'tests/Fixtures/Architecture') -Destination (Join-Path $pest 'subject') -Recurse
        composer --working-dir="$pest" install --no-interaction --no-progress --no-scripts
        Push-Location -LiteralPath $pest
        try {
            php vendor/bin/pest
        } finally {
            Pop-Location
        }
    }
} finally {
    Remove-Item -LiteralPath $scratch -Recurse -Force
}
