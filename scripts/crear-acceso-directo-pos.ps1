param(
    [string]$Url = 'http://127.0.0.1:8000/login'
)

$launcherPath = Join-Path $PSScriptRoot 'abrir-pos-kiosco.ps1'
if (-not (Test-Path -LiteralPath $launcherPath)) {
    throw 'No se encontró el lanzador del punto de venta.'
}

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

$desktopPath = [Environment]::GetFolderPath('Desktop')
$shortcutPath = Join-Path $desktopPath 'SISventas POS.lnk'
$powerShellPath = (Get-Command powershell.exe).Source
$shell = New-Object -ComObject WScript.Shell
$shortcut = $shell.CreateShortcut($shortcutPath)
$shortcut.TargetPath = $powerShellPath
$shortcut.Arguments = "-NoProfile -WindowStyle Hidden -ExecutionPolicy Bypass -File `"$launcherPath`" -Url `"$Url`""
$shortcut.WorkingDirectory = Split-Path -Parent $launcherPath
$shortcut.IconLocation = "$browserPath,0"
$shortcut.Description = 'Abrir SISventas en modo POS con impresión térmica automática'
$shortcut.Save()

Write-Output "Acceso directo creado: $shortcutPath"
