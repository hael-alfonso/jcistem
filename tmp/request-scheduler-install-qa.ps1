$ErrorActionPreference = 'Stop'
$projectRoot = (Resolve-Path (Join-Path $PSScriptRoot '..')).Path
$runAsUser = [Security.Principal.WindowsIdentity]::GetCurrent().Name
$wrapperPath = Join-Path $PSScriptRoot 'install-scheduler-elevated-qa.ps1'
$arguments = @('-NoProfile', '-ExecutionPolicy', 'Bypass', '-File', ('"' + $wrapperPath + '"'), '-RunAsUser', ('"' + $runAsUser + '"'))
$process = Start-Process -FilePath (Join-Path $PSHOME 'powershell.exe') -ArgumentList $arguments -Verb RunAs -WindowStyle Hidden -PassThru
Write-Output "Scheduler installer launched (PID $($process.Id))."
