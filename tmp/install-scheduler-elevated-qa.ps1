param([Parameter(Mandatory = $true)][string] $RunAsUser)
$ErrorActionPreference = 'Stop'
$projectRoot = (Resolve-Path (Join-Path $PSScriptRoot '..')).Path
$resultPath = Join-Path $projectRoot 'storage\logs\scheduler-install-result.json'
try {
    & (Join-Path $projectRoot 'scripts\install-windows-scheduler.ps1') -RunAsUser $RunAsUser
    @{status = 'success'; finished_at = (Get-Date).ToString('o')} | ConvertTo-Json | Set-Content -LiteralPath $resultPath
} catch {
    @{status = 'failed'; message = $_.Exception.Message; finished_at = (Get-Date).ToString('o')} | ConvertTo-Json | Set-Content -LiteralPath $resultPath
    exit 1
}
