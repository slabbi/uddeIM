<#
Builds the uddeIM release files from the committed source files.

    powershell -ExecutionPolicy Bypass -File build\build.ps1
    powershell -ExecutionPolicy Bypass -File build\build.ps1 -SetVersion 6.0.0

-SetVersion writes the version number into all manifests and stops. Check and
commit that change, then run the script again without -SetVersion.

Result, in build\output:
    pkg_uddeim_<version>.zip              one installation package, also used by the Joomla updater
    uddeIM_<version>_j50_unzip1st.zip     all separate extensions and the documentation
    plug_uddeim_<name>_<version>.zip      the chat window and each add-on, used by the Joomla updater
    uddeim_update.xml, updates\*.xml      update data for this release, with checksums

Publish the GitHub release (tag v<version>) with all ZIP files first. Only then
replace uddeim_update.xml and the files in the directory updates in the main
directory: installed sites read these files directly from the main branch.
#>
param(
    [string]$SetVersion = '',
    [string]$OutputDir = ''
)

$ErrorActionPreference = 'Stop'
$root = Split-Path -Parent $PSScriptRoot
if (-not $OutputDir) { $OutputDir = Join-Path $PSScriptRoot 'output' }
Add-Type -AssemblyName System.IO.Compression
Add-Type -AssemblyName System.IO.Compression.FileSystem

# Extensions in the installation package: source directory, manifest, name of the ZIP
$packageParts = @(
    @('components/com_uddeim',                 'uddeim.xml',                     'com_uddeim'),
    @('modules/mod_uddeim',                    'mod_uddeim.xml',                 'mod_uddeim'),
    @('modules/mod_uddeim_mailbox',            'mod_uddeim_mailbox.xml',         'mod_uddeim_mailbox'),
    @('modules/mod_uddeim_simple_notifier',    'mod_uddeim_simple_notifier.xml', 'mod_uddeim_simple_notifier'),
    @('modules/mod_uddeim_statistics',         'mod_uddeim_statistics.xml',      'mod_uddeim_statistics'),
    @('plugins/plug_uddeim_contentlink',       'uddeim_contentlink.xml',         'plug_uddeim_contentlink'),
    @('plugins/plug_uddeim_kunena',            'uddeim_kunena.xml',              'plug_uddeim_kunena'),
    @('plugins/plug_uddeim_hooks',             'uddeim_hooks.xml',               'plug_uddeim_hooks'),
    @('plugins/plug_uddeim_user',              'uddeim.xml',                     'plug_uddeim_user'),
    @('plugins/plug_uddeim_task',              'uddeim.xml',                     'plug_uddeim_task'),
    @('plugins/plug_uddeim_privacy',           'uddeim.xml',                     'plug_uddeim_privacy'),
    @('plugins/plug_uddeim_actionlog',         'uddeim.xml',                     'plug_uddeim_actionlog'),
    @('integrations/kunena7',                  'uddeimmodern.xml',               'plg_system_uddeimmodern'),
    @('integrations/kunena7-module',           'mod_uddeimmodern.xml',           'mod_uddeimmodern')
)

# Extensions that are only available as separate downloads: source directory, manifest, name of the ZIP
$separateParts = @(
    @('integrations/community-builder/cb2_plug_pms_uddeim',             'pms.uddeim.xml',             'cb2_plug_pms_uddeim'),
    @('integrations/community-builder/cb2_plug_pms_uddeim_blocking',    'blocking.uddeim.xml',        'cb2_plug_pms_uddeim_blocking'),
    @('integrations/community-builder/cb2_plug_pms_uddeim_inbox',       'pms.showinbox.xml',          'cb2_plug_pms_uddeim_inbox'),
    @('integrations/community-builder/cb2_plug_pms_uddeim_profilelink', 'pms.uddeim.profilelink.xml', 'cb2_plug_pms_uddeim_profilelink')
)
# Add-ons for other extensions and the chat window, also separate downloads. The Joomla installer installs and updates them.
# The manifest of each has the address of its file in the directory updates.
$addonParts = @(
    , @('integrations/joomcck', 'uddeim_joomcck.xml', 'plug_uddeim_joomcck')
    , @('integrations/joomgallery', 'uddeim_joomgallery.xml', 'plug_uddeim_joomgallery')
    , @('integrations/hikashop', 'uddeim_hikashop.xml', 'plug_uddeim_hikashop')
    , @('integrations/jem', 'uddeim_jem.xml', 'plug_uddeim_jem')
    , @('integrations/jcomments', 'uddeim_jcomments.xml', 'plug_uddeim_jcomments')
    , @('integrations/ats', 'uddeim_ats.xml', 'plug_uddeim_ats')
    , @('plugins/plug_uddeim_chat', 'uddeim_chat.xml', 'plug_uddeim_chat')
)
$documentation = @('DEVELOPER', 'LICENSES', 'README')

$packageManifest = 'packages/pkg_uddeim/pkg_uddeim.xml'
$versionFile     = 'components/com_uddeim/admin/admin.shared.php'
$versionPattern  = '(?m)^(\$checkversion\s*=\s*")([^"]*)(")'
$xmlPattern      = '(<version>)([^<]*)(</version>)'
# In a Community Builder plugin, <release> is the version of the plugin. <version> is the version of
# Community Builder: it refuses a plugin with a number higher than its own.
$cbPattern       = '(<release>)([^<]*)(</release>)'
# Reads and writes every byte unchanged
$bytes = [Text.Encoding]::GetEncoding(28591)

function Find-Git {
    $command = Get-Command git -ErrorAction SilentlyContinue
    if ($command) { return $command.Source }
    if ($env:LOCALAPPDATA) {
        $found = Get-ChildItem (Join-Path $env:LOCALAPPDATA 'GitHubDesktop\app-*\resources\app\git\cmd\git.exe') -ErrorAction SilentlyContinue |
            Sort-Object LastWriteTime | Select-Object -Last 1
        if ($found) { return $found.FullName }
    }
    throw 'Git was not found. Install Git or GitHub Desktop.'
}

function Get-VersionFiles {
    foreach ($part in $packageParts) { , @(($part[0] + '/' + $part[1]), $xmlPattern) }
    foreach ($part in $separateParts) { , @(($part[0] + '/' + $part[1]), $cbPattern) }
    foreach ($part in $addonParts) { , @(($part[0] + '/' + $part[1]), $xmlPattern) }
    , @($packageManifest, $xmlPattern)
    , @($versionFile, $versionPattern)
}

function Read-Version($file, $pattern) {
    $match = [regex]::Match([IO.File]::ReadAllText((Join-Path $root $file), $bytes), $pattern)
    if (-not $match.Success) { throw "No version number found in $file" }
    return $match.Groups[2].Value
}

# Adds one file to a ZIP. Forward slashes and a fixed date give the same ZIP for the same source.
function Add-Entry($zip, [string]$name, [byte[]]$content, $date) {
    $entry = $zip.CreateEntry($name, [IO.Compression.CompressionLevel]::Optimal)
    $entry.LastWriteTime = $date
    $stream = $entry.Open()
    try { $stream.Write($content, 0, $content.Length) } finally { $stream.Dispose() }
}

function New-Zip([string]$path, $entries, $date) {
    if (Test-Path $path) { Remove-Item $path }
    $zip = [IO.Compression.ZipFile]::Open($path, [IO.Compression.ZipArchiveMode]::Create)
    try { foreach ($entry in $entries) { Add-Entry $zip $entry[0] $entry[1] $date } } finally { $zip.Dispose() }
}

# Makes a ZIP of one directory from the last commit, without local changes or line ending conversion.
# With level 0 the files are stored without compression.
function New-SourceZip([string]$directory, [string]$path, [int]$level = 6) {
    & $git -C (Join-Path $root $directory) -c core.autocrlf=false -c core.eol=lf archive --format=zip "-$level" -o $path HEAD
    if ($LASTEXITCODE -ne 0) { throw "git archive failed for $directory" }
}

# Writes the file in which Joomla looks for a new version of one extension.
function New-UpdateFile([string]$file, [string]$name, [string]$description, [string[]]$identity, [string]$download, [string]$hash) {
    $tag = 'stable'
    if ($version -match '-(alpha|beta|rc|dev)') { $tag = $Matches[1].ToLowerInvariant() }
    $repository = 'https://github.com/slabbi/uddeIM'
    $lines = @(
        '<?xml version="1.0" encoding="utf-8"?>',
        '<updates>',
        '    <update>',
        "        <name>$name</name>",
        "        <description>$description</description>"
    ) + @($identity | ForEach-Object { "        $_" }) + @(
        "        <version>$version</version>",
        "        <infourl title=`"uddeIM $version`">$repository/releases/tag/v$version</infourl>",
        '        <downloads>',
        "            <downloadurl type=`"full`" format=`"zip`">$repository/releases/download/v$version/$download</downloadurl>",
        '        </downloads>',
        "        <sha256>$hash</sha256>",
        '        <tags>',
        "            <tag>$tag</tag>",
        '        </tags>',
        '        <maintainer>Stephan Slabihoud, v5 joomod.de</maintainer>',
        "        <maintainerurl>$repository</maintainerurl>",
        '        <targetplatform name="joomla" version="5.*|6.*" />',
        '        <php_minimum>8.1</php_minimum>',
        '    </update>',
        '</updates>'
    )
    [IO.File]::WriteAllText((Join-Path $OutputDir $file), (($lines -join "`n") + "`n"), $bytes)
}

if ($SetVersion) {
    if ($SetVersion -notmatch '^\d+\.\d+\.\d+(-[0-9A-Za-z.]+)?$') { throw "Not a valid version number: $SetVersion" }
    foreach ($item in Get-VersionFiles) {
        $old  = Read-Version $item[0] $item[1]
        $path = Join-Path $root $item[0]
        $text = [IO.File]::ReadAllText($path, $bytes)
        $text = ([regex]$item[1]).Replace($text, ('${1}' + $SetVersion + '${3}'), 1)
        [IO.File]::WriteAllText($path, $text, $bytes)
        Write-Host ('{0,-14} -> {1}  {2}' -f $old, $SetVersion, $item[0])
    }
    Write-Host 'Version numbers changed. Check and commit them, then build without -SetVersion.'
    exit 0
}

$git = Find-Git
$changes = & $git -C $root status --porcelain
if ($LASTEXITCODE -ne 0) { throw 'git status failed' }
if ($changes) { throw "There are uncommitted changes. Commit them first:`n$($changes -join "`n")" }

$version = Read-Version $packageManifest $xmlPattern
$wrong = @(Get-VersionFiles | ForEach-Object {
    $found = Read-Version $_[0] $_[1]
    if ($found -ne $version) { "  $found  $($_[0])" }
})
if ($wrong) { throw "These files do not have version $version. Use -SetVersion first:`n$($wrong -join "`n")" }

$seconds = [long](& $git -C $root log -1 --format=%ct)
$date    = [DateTimeOffset]::FromUnixTimeSeconds($seconds)
$env:TZ  = 'UTC'

if (-not (Test-Path $OutputDir)) { New-Item -ItemType Directory $OutputDir | Out-Null }
$OutputDir = (Resolve-Path $OutputDir).Path
$temp = Join-Path ([IO.Path]::GetTempPath()) ('uddeim-build-' + [Guid]::NewGuid().ToString('N'))
New-Item -ItemType Directory $temp | Out-Null

try {
    $packageEntries = @()
    $archiveEntries = @()
    $archiveName    = "uddeIM_${version}_j50_unzip1st"

    foreach ($name in @('pkg_uddeim.xml', 'script.php')) {
        $packageEntries += , @($name, [IO.File]::ReadAllBytes((Join-Path $root "packages/pkg_uddeim/$name")))
    }
    foreach ($part in $packageParts) {
        $path = Join-Path $temp ($part[2] + '.zip')
        New-SourceZip $part[0] $path
        $archiveEntries += , @(($archiveName + '/' + $part[2] + '_j50.zip'), [IO.File]::ReadAllBytes($path))
        # Stored in the package, so that the package compresses each extension as a whole. The many small
        # and equal files of the templates then take much less space.
        $path = Join-Path $temp ($part[2] + '-stored.zip')
        New-SourceZip $part[0] $path 0
        $packageEntries += , @(('packages/' + $part[2] + '.zip'), [IO.File]::ReadAllBytes($path))
    }
    foreach ($part in $separateParts + $addonParts) {
        $path = Join-Path $temp ($part[2] + '.zip')
        New-SourceZip $part[0] $path
        $archiveEntries += , @(($archiveName + '/' + $part[2] + '_j50.zip'), [IO.File]::ReadAllBytes($path))
    }
    foreach ($directory in $documentation) {
        $path = Join-Path $temp ($directory + '.zip')
        New-SourceZip $directory $path
        $source = [IO.Compression.ZipFile]::OpenRead($path)
        try {
            foreach ($entry in $source.Entries) {
                if ($entry.FullName.EndsWith('/')) { continue }
                $memory = New-Object IO.MemoryStream
                $stream = $entry.Open()
                try { $stream.CopyTo($memory) } finally { $stream.Dispose() }
                $archiveEntries += , @("$archiveName/$directory/$($entry.FullName)", $memory.ToArray())
            }
        } finally { $source.Dispose() }
    }

    $packageName = "pkg_uddeim_$version.zip"
    $packagePath = Join-Path $OutputDir $packageName
    New-Zip $packagePath $packageEntries $date
    New-Zip (Join-Path $OutputDir ($archiveName + '.zip')) $archiveEntries $date

    # The update is offered for com_uddeim, because every installed version already reads this file.
    $hash  = (Get-FileHash $packagePath -Algorithm SHA256).Hash.ToLowerInvariant()
    $major = $version -replace '^(\d+\.\d+).*$', '$1'
    New-UpdateFile 'uddeim_update.xml' "uddeIM $version" "uddeIM $major PMS" @('<element>com_uddeim</element>', '<type>component</type>') $packageName $hash

    # The chat window and the add-ons are not in the package. Each has its own download and update file, because
    # Joomla takes only one update from a file.
    $updateDir = Join-Path $OutputDir 'updates'
    if (-not (Test-Path $updateDir)) { New-Item -ItemType Directory $updateDir | Out-Null }
    $addonNames = @()
    foreach ($part in $addonParts) {
        $addonName = "$($part[2])_$version.zip"
        $addonPath = Join-Path $OutputDir $addonName
        New-SourceZip $part[0] $addonPath
        $manifest = [IO.File]::ReadAllText((Join-Path $root ($part[0] + '/' + $part[1])), $bytes)
        $title    = [regex]::Match($manifest, '<name>([^<]*)</name>').Groups[1].Value
        $group    = [regex]::Match($manifest, '<extension [^>]*group="([^"]*)"').Groups[1].Value
        $identity = @("<element>$($part[1] -replace '\.xml$', '')</element>", '<type>plugin</type>', "<folder>$group</folder>", '<client>site</client>')
        New-UpdateFile "updates/$($part[2]).xml" "$title $version" $title $identity $addonName (Get-FileHash $addonPath -Algorithm SHA256).Hash.ToLowerInvariant()
        $addonNames += $addonName
    }

    Write-Host "Built uddeIM $version from commit $(& $git -C $root rev-parse --short HEAD)"
    Write-Host "  $packageName"
    Write-Host "  $archiveName.zip"
    foreach ($addonName in $addonNames) { Write-Host "  $addonName" }
    Write-Host '  uddeim_update.xml and the directory updates'
    Write-Host "SHA-256 of the package: $hash"
    Write-Host "Files are in $OutputDir"
} finally {
    Remove-Item $temp -Recurse -Force
}
