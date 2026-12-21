#Requires -Version 7.4

param(
    [Parameter(Mandatory)]
    [ValidatePattern('^v[0-9]+\.[0-9]+\.[0-9]+(?:-[a-zA-Z0-9.-]+)?$')]
    [string]$Tag,
    [switch]$FromPackagist
)

$ErrorActionPreference = 'Stop'
$PSNativeCommandUseErrorActionPreference = $true

$root = (Get-Item -LiteralPath (Join-Path $PSScriptRoot '../..')).FullName
$ref = "refs/tags/$Tag"
if ((git -C $root cat-file -t $ref) -cne 'tag') {
    throw 'Release verification requires an annotated tag.'
}
$commit = git -C $root rev-parse --verify "$ref^{commit}"
if ((git -C $root rev-parse HEAD) -cne $commit) {
    throw 'Check out the requested tag before verifying its consumer.'
}

$version = $Tag.Substring(1)
$manifest = @{
    name = 'archunitphp-fixtures/release-consumer'
    description = 'External architecture check for a tagged ArchUnitPHP release.'
    license = 'MIT'
    require = @{ 'lukasniessen/archunitphp' = $version }
    config = @{ 'allow-plugins' = $false }
}
if (!$FromPackagist) {
    $manifest.repositories = @(@{ type = 'git'; url = $root; only = @('lukasniessen/archunitphp') })
}

$consumer = [IO.Directory]::CreateTempSubdirectory('archunitphp-release-').FullName
try {
    $manifest | ConvertTo-Json -Depth 5 | Set-Content -LiteralPath (Join-Path $consumer 'composer.json') -Encoding utf8
    Copy-Item -LiteralPath (Join-Path $root 'tests/Fixtures/Consumer/smoke.php') -Destination $consumer
    composer --working-dir="$consumer" update --prefer-dist --no-dev --no-interaction --no-progress --no-plugins --no-scripts
    composer --working-dir="$consumer" check-platform-reqs --no-dev

    $installed = Get-Content -Raw -LiteralPath (Join-Path $consumer 'vendor/composer/installed.json') | ConvertFrom-Json
    $package = @($installed.packages | Where-Object name -CEQ 'lukasniessen/archunitphp')
    if ($package.Count -ne 1 -or $package[0].version.TrimStart('v') -cne $version -or
        $package[0].source.reference -cne $commit) {
        throw 'Composer installed a different version or source reference.'
    }
    php (Join-Path $consumer 'smoke.php')
    Write-Output "Verified lukasniessen/archunitphp $Tag at $commit."
} finally {
    $directory = Get-Item -LiteralPath $consumer
    if ($directory.Parent.FullName -ne (Get-Item -LiteralPath ([IO.Path]::GetTempPath())).FullName.TrimEnd('\', '/') -or
        $directory.Name -notlike 'archunitphp-release-*' -or $directory.LinkType) {
        throw 'Unexpected release test directory.'
    }
    Remove-Item -LiteralPath $directory.FullName -Recurse -Force
}
