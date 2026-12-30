$ErrorActionPreference = 'Stop'
Get-CimInstance Win32_Process -Filter "Name='php.exe'" | ForEach-Object {
    [PSCustomObject]@{Id=$_.ProcessId; Parent=$_.ParentProcessId; Command=$_.CommandLine; Started=$_.CreationDate}
} | ConvertTo-Json -Compress
$parseTokens = $null
$parseErrors = $null
[System.Management.Automation.Language.Parser]::ParseFile((Join-Path $PSScriptRoot '..\scripts\install-windows-scheduler.ps1'), [ref]$parseTokens, [ref]$parseErrors) | Out-Null
if ($parseErrors) { $parseErrors | Format-List; exit 1 }
Write-Output 'Scheduler installer syntax passed.'
