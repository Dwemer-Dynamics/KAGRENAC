# Checks, builds and installs this mod from Windows.
#
#   tools\mod.ps1 doctor [-WslDistro <distro>]                    What is installed and what is missing. Changes nothing.
#   tools\mod.ps1 check  [-WslDistro <distro>]                    Checks the server's code and builds the client.
#   tools\mod.ps1 build                                           Builds the client.
#   tools\mod.ps1 deploy -WslDistro <distro>                      Installs or updates the committed mod in DwemerDistro.
#   tools\mod.ps1 pair   -WslDistro <distro> -OutFile <new file>  Writes the client's private config.json.
#                        [-ServerUrl <address>]                   The server as the game PC sees it, for two computers.
#
# "wsl -l -v" lists the distros. If scripts are blocked: powershell -ExecutionPolicy Bypass -File tools\mod.ps1 ...
[CmdletBinding()]
param(
    [Parameter(Position = 0)][ValidateSet("doctor", "check", "build", "deploy", "pair")][string]$Command = "doctor",
    [ValidatePattern('^[A-Za-z0-9._-]{0,64}$')][string]$WslDistro = "",
    [string]$OutFile = "",
    [string]$ServerUrl = ""
)
$ErrorActionPreference = "Stop"
$env:WSL_UTF8 = "1"
$repo = Split-Path -Parent $PSScriptRoot
$manifest = Get-Content -Raw -Encoding UTF8 -LiteralPath (Join-Path $repo "server\dwemer-mod.json") | ConvertFrom-Json
$buildRoot = Join-Path $env:LOCALAPPDATA "DwemerDynamics\Kagrenac\projects\$($manifest.id)\client"

function Say([string]$kind, [string]$text) {
    $color = @{ OK = "Green"; WARN = "Yellow"; FAIL = "Red"; INFO = "Gray" }[$kind]
    Write-Host "[$kind] $text" -ForegroundColor $color
}

# Runs a program and returns its lines, errors included. The caller checks $LASTEXITCODE.
function Invoke-Native([scriptblock]$command) {
    $ErrorActionPreference = "Continue"
    & $command 2>&1 | ForEach-Object { "$_" }
}

function Require-Distro {
    if (-not $WslDistro) { throw "Pass -WslDistro <distro>. 'wsl -l -v' lists the names." }
    $names = @(Invoke-Native { & wsl.exe -l -q } | ForEach-Object { ($_ -replace "`0", "").Trim() } | Where-Object { $_ })
    if ($names -notcontains $WslDistro) { throw "There is no WSL distro named $WslDistro. 'wsl -l -v' lists the names." }
}

# What DwemerDistro knows about this mod, or $null when it is not installed there.
function Get-Installed {
    $text = (Invoke-Native { & wsl.exe -d $WslDistro -u root --exec sh -c 'ddistro_custom_mod status $1 --json 2>/dev/null' sh $manifest.id }) -join "`n"
    if ($LASTEXITCODE -ne 0 -or -not $text) { return $null }
    $document = $text | ConvertFrom-Json
    if ($document.mods) { return @($document.mods)[0] }
    return $document
}

function ConvertTo-WslPath([string]$path) {
    $out = @(Invoke-Native { & wsl.exe -d $WslDistro -u root --exec wslpath -u $path })
    if ($LASTEXITCODE -ne 0 -or $out.Count -ne 1) { throw "WSL could not find $path." }
    return $out[0]
}

function Invoke-Doctor {
    if (Get-Command git -ErrorAction SilentlyContinue) { Say OK "Git" } else { Say FAIL "Git is missing: https://git-scm.com" }
    $vswhere = Join-Path ${env:ProgramFiles(x86)} "Microsoft Visual Studio\Installer\vswhere.exe"
    $studio = if (Test-Path -LiteralPath $vswhere) {
        & $vswhere -latest -products '*' -requires Microsoft.VisualStudio.Component.VC.Tools.x86.x64 -property installationPath | Select-Object -First 1
    }
    if ($studio) { Say OK "C++ build tools: $studio" }
    else { Say FAIL "Install Visual Studio 2022 or its Build Tools with 'Desktop development with C++'." }
    $pyVer = $null
    if (Get-Command py -ErrorAction SilentlyContinue) { $pyVer = (Invoke-Native { & py -3 --version } | Select-Object -First 1) }
    if ((-not $pyVer -or $LASTEXITCODE -ne 0) -and (Get-Command python -ErrorAction SilentlyContinue)) { $pyVer = (Invoke-Native { & python --version } | Select-Object -First 1) }
    if ($pyVer -match '^Python 3\.(\d+)' -and [int]$Matches[1] -ge 11) { Say OK "$($pyVer.Trim()), for publishing" }
    else { Say INFO "Python 3.11 or newer is missing. Only publishing needs it." }
    if (-not $WslDistro) { Say INFO "Pass -WslDistro <distro> to check the server too."; return }
    Require-Distro
    $running = @(Invoke-Native { & wsl.exe --list --running --quiet } | ForEach-Object { ($_ -replace "`0", "").Trim() } | Where-Object { $_ })
    if ($running -notcontains $WslDistro) {
        Say WARN "$WslDistro is stopped. Start DwemerDistro, then run doctor again to check Core, PHP 8.4 and the server."
        return
    }
    $marker = 'core=$(command -v ddistro_custom_mod) && grep -q DWEMER_MOD_WS_PORT $core'
    $null = Invoke-Native { & wsl.exe -d $WslDistro -u root --exec sh -c $marker }
    if ($LASTEXITCODE -ne 0) { Say FAIL "$WslDistro is not a DwemerDistro or is too old for this mod. Click Update Distro."; return }
    $phpVer = (Invoke-Native { & wsl.exe -d $WslDistro -u dwemer --exec php -r 'echo PHP_MAJOR_VERSION.chr(46).PHP_MINOR_VERSION;' } | Select-Object -Last 1)
    if ($LASTEXITCODE -ne 0 -or $phpVer -notmatch '^(\d+)\.(\d+)$' -or ([int]$Matches[1] * 100 + [int]$Matches[2]) -lt 804) {
        $shown = if ($LASTEXITCODE -eq 0 -and $phpVer -match '^\d+\.\d+$') { $phpVer.Trim() } else { "unknown" }
        Say FAIL "$WslDistro runs PHP $shown; $($manifest.name) needs PHP 8.4 (Debian 13). Update Distro keeps Debian 12 on PHP 8.2; run the Debian 13 upgrade in the Launcher's OS maintenance."
        return
    }
    Say OK "DwemerDistro in $WslDistro (PHP $($phpVer.Trim()))"
    $installed = Get-Installed
    if (-not $installed) { Say INFO "$($manifest.name) is not installed there yet. Run deploy."; return }
    Say $(if ($installed.state -eq "ready") { "OK" } else { "FAIL" }) "$($manifest.name): $($installed.state), commit $($installed.commit)"
    try {
        $health = Invoke-RestMethod -Uri $installed.health_url -TimeoutSec 10
        if ($health.ok) { Say OK "Server answers. Dashboard: $($installed.dashboard_url)" } else { Say FAIL "Server is not healthy: $($health.error)" }
    } catch { Say FAIL "Server does not answer at $($installed.health_url): $($_.Exception.Message)" }
}

function Invoke-Build {
    & powershell.exe -NoProfile -ExecutionPolicy Bypass -File (Join-Path $repo "client\scripts\build.ps1") -BuildRoot $buildRoot
    if ($LASTEXITCODE -ne 0) { throw "The client build failed." }
}

function Invoke-Check {
    # The server is written for PHP 8.4. An older one would report errors that are none.
    $php = Get-Command php -ErrorAction SilentlyContinue
    $version = if ($php) { Invoke-Native { & php -r 'echo PHP_VERSION_ID;' } | Select-Object -Last 1 }
    if ($version -match '^\d+$' -and [int]$version -ge 80400) {
        & php (Join-Path $repo "server\bin\check.php")
        if ($LASTEXITCODE -ne 0) { throw "The server check failed." }
    } elseif ($WslDistro) {
        Require-Distro
        $wslPhp = (Invoke-Native { & wsl.exe -d $WslDistro -u dwemer --exec php -r 'echo PHP_VERSION_ID;' } | Select-Object -Last 1)
        if ($LASTEXITCODE -ne 0 -or $wslPhp -notmatch '^\d+$' -or [int]$wslPhp -lt 80400) {
            throw "$WslDistro does not run PHP 8.4 (Debian 13). Run the Debian 13 upgrade in the Launcher's OS maintenance."
        }
        & wsl.exe -d $WslDistro -u dwemer --exec php (ConvertTo-WslPath (Join-Path $repo "server\bin\check.php"))
        if ($LASTEXITCODE -ne 0) { throw "The server check failed." }
    } else {
        Say WARN "The server's code was not checked: PHP 8.4 is not on this PC. Pass -WslDistro <distro> to use the one there."
    }
    Invoke-Build
    Say OK "Checks done."
}

function Invoke-Deploy {
    Require-Distro
    $pending = @(Invoke-Native { & git -C $repo status --porcelain --untracked-files=all })
    if ($LASTEXITCODE -ne 0) { throw "This folder is not a Git repository." }
    if ($pending.Count) { throw "$($pending.Count) files are not committed, such as '$($pending[0])'. Only the committed mod is installed." }
    $commit = Invoke-Native { & git -C $repo rev-parse --verify --quiet HEAD } | Select-Object -Last 1
    if ($commit -cnotmatch '^[0-9a-f]{40}$') { throw "There is no commit yet." }
    $bundle = Join-Path ([System.IO.Path]::GetTempPath()) "$($manifest.id)-$([System.Guid]::NewGuid().ToString('N')).bundle"
    try {
        $null = Invoke-Native { & git -C $repo bundle create --quiet $bundle HEAD }
        if ($LASTEXITCODE -ne 0) { throw "Git could not pack the commit." }
        $checksum = (Get-FileHash -LiteralPath $bundle -Algorithm SHA256).Hash.ToLowerInvariant()
        & wsl.exe -d $WslDistro -u root --exec bash (ConvertTo-WslPath (Join-Path $PSScriptRoot "deploy.sh")) $manifest.id $commit (ConvertTo-WslPath $bundle) $checksum
        if ($LASTEXITCODE -ne 0) { throw "The deploy did not finish. See above." }
    } finally {
        Remove-Item -LiteralPath $bundle -Force -ErrorAction SilentlyContinue
    }
}

function Invoke-Pair {
    Require-Distro
    if ($OutFile -notmatch '^[A-Za-z]:\\') { throw "Pass -OutFile with a full path, such as D:\Game\Mods\ExampleMod\config.json." }
    $target = [System.IO.Path]::GetFullPath($OutFile)
    $folder = Split-Path -Parent $target
    if (-not (Test-Path -LiteralPath $folder -PathType Container)) { throw "$folder does not exist." }
    if (Test-Path -LiteralPath $target) { throw "$target already exists. Choose a new file, or move that one away yourself." }
    for ($dir = Get-Item -LiteralPath $folder -Force; $dir; $dir = $dir.Parent) {
        if (Test-Path -LiteralPath (Join-Path $dir.FullName ".git")) { throw "$folder is in a Git repository. The file holds a secret; put it elsewhere." }
    }
    $installed = Get-Installed
    if (-not $installed -or $installed.state -ne "ready") { throw "$($manifest.name) does not run in $WslDistro. Run deploy first." }
    $url = if ($ServerUrl) { $ServerUrl.TrimEnd("/") } else { $installed.health_url -replace "/$([regex]::Escape($manifest.health_path))$", "" }

    if ($url -notmatch '^https?://[^\s*?]+$') { throw "-ServerUrl must be an http address, such as http://192.168.1.20:19000/ExampleModServer/server." }

    # The server writes the file into a folder only it can read. Here it is read into memory and never shown.
    # No double quotes in the script: Windows PowerShell would lose them.
    $script = 'umask 077; dir=$(mktemp -d); root=$1/server; test -d $root || root=$1; ' +
        'php $root/bin/pair.php --out $dir/config.json --server-url $2 && cat $dir/config.json; status=$?; rm -rf -- $dir; exit $status'
    $lines = @(Invoke-Native { & wsl.exe -d $WslDistro -u dwemer --exec sh -c $script sh $installed.folder $url })
    if ($LASTEXITCODE -ne 0) { throw "The server refused: $($lines | Where-Object { $_ -like 'pair: *' })" }
    $json = ($lines | Where-Object { $_ -notlike "Wrote *" }) -join "`n"
    # An error message of ConvertFrom-Json could quote the secret, so it is dropped.
    $config = try { $json | ConvertFrom-Json } catch { $null }
    if (-not $config.token) { throw "The server's answer is not a client config. Nothing was written." }

    # Close the empty file to everyone else first, then write the secret into it.
    $null = New-Item -ItemType File -Path $target
    $me = [System.Security.Principal.WindowsIdentity]::GetCurrent().User.Value
    $null = Invoke-Native { & icacls.exe $target /inheritance:r /grant:r "*${me}:F" "*S-1-5-18:F" "*S-1-5-32-544:F" }
    if ($LASTEXITCODE -ne 0) { Remove-Item -LiteralPath $target; throw "$target could not be made private. Nothing was written." }
    [System.IO.File]::WriteAllText($target, $json, (New-Object System.Text.UTF8Encoding $false))
    Say OK "Wrote $target for $url. Only you can read it; it holds the server's secret."
}

try {
    & "Invoke-$Command"
} catch {
    Say FAIL $_.Exception.Message
    exit 1
}
