$ErrorActionPreference = 'Stop'
$projectRoot = (Resolve-Path (Join-Path $PSScriptRoot '..')).Path
$artisanProcess = Get-CimInstance Win32_Process -Filter 'ProcessId=15444'
$webProcess = Get-CimInstance Win32_Process -Filter 'ProcessId=9508'
if (-not $artisanProcess -or $artisanProcess.CommandLine -ne '"C:\xampp\php\php.exe" artisan serve') {
    throw 'The expected Artisan server has changed. No process was stopped.'
}
if (-not $webProcess -or $webProcess.CommandLine -notmatch '127\.0\.0\.1:8000' -or
    $webProcess.CommandLine -notlike ('*' + $projectRoot + '\server.php*')) {
    throw 'The expected local HTTP worker has changed. No process was stopped.'
}
Stop-Process -Id $artisanProcess.ProcessId -ErrorAction Stop
$webProcessNow = Get-CimInstance Win32_Process -Filter 'ProcessId=9508'
if ($webProcessNow -and $webProcessNow.CommandLine -eq $webProcess.CommandLine) {
    Stop-Process -Id $webProcessNow.ProcessId -ErrorAction Stop
}
& (Join-Path $projectRoot 'scripts\serve-local.ps1') -Background -WarmUp
