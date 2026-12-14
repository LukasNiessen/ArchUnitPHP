#Requires -Version 7.4

$ErrorActionPreference = 'Stop'
$PSNativeCommandUseErrorActionPreference = $true

$root = (Get-Item -LiteralPath (Join-Path $PSScriptRoot '../..')).FullName
$scratch = [IO.Directory]::CreateTempSubdirectory('archunitphp-').FullName

try {
    $package = Join-Path $scratch 'package'
    $consumer = Join-Path $scratch 'consumer'

    composer --working-dir="$root" archive --format=zip --file=archunitphp --dir="$scratch"
    Expand-Archive -LiteralPath (Join-Path $scratch 'archunitphp.zip') -DestinationPath $package

    foreach ($path in @('composer.lock', 'tests', 'vendor')) {
        if (Test-Path -LiteralPath (Join-Path $package $path)) {
            throw "Unexpected development files in the Composer archive ($path)."
        }
    }

    Copy-Item -LiteralPath (Join-Path $root 'tests/Fixtures/Consumer') -Destination $consumer -Recurse
    composer --working-dir="$consumer" install --no-dev --no-interaction --no-plugins --no-scripts
    php (Join-Path $consumer 'smoke.php')
} finally {
    Remove-Item -LiteralPath $scratch -Recurse -Force
}
