param(
    [string]$Url = 'http://127.0.0.1:8000/login',
    [switch]$ConfigureOnly
)

$browserCandidates = @(
    (Join-Path $env:ProgramFiles 'Google\Chrome\Application\chrome.exe'),
    (Join-Path ${env:ProgramFiles(x86)} 'Google\Chrome\Application\chrome.exe'),
    (Join-Path $env:LOCALAPPDATA 'Google\Chrome\Application\chrome.exe'),
    (Join-Path $env:ProgramFiles 'Microsoft\Edge\Application\msedge.exe'),
    (Join-Path ${env:ProgramFiles(x86)} 'Microsoft\Edge\Application\msedge.exe')
)

$browserPath = $browserCandidates | Where-Object { Test-Path -LiteralPath $_ } | Select-Object -First 1

if (-not $browserPath) {
    throw 'No se encontró Google Chrome ni Microsoft Edge en este equipo.'
}

$profilePath = Join-Path $env:LOCALAPPDATA 'SISventas\KioskProfile'
New-Item -ItemType Directory -Path $profilePath -Force | Out-Null

$defaultProfilePath = Join-Path $profilePath 'Default'
$preferencesPath = Join-Path $defaultProfilePath 'Preferences'
New-Item -ItemType Directory -Path $defaultProfilePath -Force | Out-Null

try {
    $preferences = if (Test-Path -LiteralPath $preferencesPath) {
        Get-Content -LiteralPath $preferencesPath -Raw | ConvertFrom-Json
    } else {
        [pscustomobject]@{}
    }

    if ($null -eq $preferences.printing) {
        $preferences | Add-Member -MemberType NoteProperty -Name 'printing' -Value ([pscustomobject]@{}) -Force
    }
    if ($null -eq $preferences.printing.print_preview_sticky_settings) {
        $preferences.printing | Add-Member -MemberType NoteProperty -Name 'print_preview_sticky_settings' -Value ([pscustomobject]@{}) -Force
    }

    $savedState = $preferences.printing.print_preview_sticky_settings.appState
    $printState = if ($savedState) {
        $savedState | ConvertFrom-Json
    } else {
        [pscustomobject]@{ version = 2 }
    }

    $printState | Add-Member -MemberType NoteProperty -Name 'isHeaderFooterEnabled' -Value $false -Force
    $printState | Add-Member -MemberType NoteProperty -Name 'marginsType' -Value 1 -Force
    $preferences.printing.print_preview_sticky_settings | Add-Member -MemberType NoteProperty -Name 'appState' -Value ($printState | ConvertTo-Json -Depth 100 -Compress) -Force

    $preferencesJson = $preferences | ConvertTo-Json -Depth 100 -Compress
    [System.IO.File]::WriteAllText($preferencesPath, $preferencesJson, (New-Object System.Text.UTF8Encoding($false)))
} catch {
    throw "No se pudo preparar Chrome sin encabezados ni pies de página: $($_.Exception.Message)"
}

if ($ConfigureOnly) {
    Write-Output "Perfil POS configurado sin encabezados ni pies de página: $profilePath"
    exit 0
}

$arguments = @(
    "--app=$Url",
    "--user-data-dir=`"$profilePath`"",
    '--kiosk',
    '--kiosk-printing',
    '--start-maximized',
    '--no-first-run',
    '--disable-session-crashed-bubble'
)

Start-Process -FilePath $browserPath -ArgumentList $arguments
