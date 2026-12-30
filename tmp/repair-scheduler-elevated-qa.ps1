param([Parameter(Mandatory = $true)][string] $RunAsUser)
$ErrorActionPreference = 'Stop'
$projectRoot = (Resolve-Path (Join-Path $PSScriptRoot '..')).Path
$receiptPath = Join-Path $projectRoot 'storage/logs/scheduler-repair-result.json'
$service = New-Object -ComObject Schedule.Service
$service.Connect()
$folder = $service.GetFolder('\')
$existing = $folder.GetTask('JCISTEM Laravel Scheduler')
$wasEnabled = $existing.Enabled
try {
    # Pause new triggers while the current run finishes or reaches its existing limit.
    # Leave its process and database transactions alone.
    $existing.Enabled = $false
    $deadline = (Get-Date).AddMinutes(6)
    do {
        $existing = $folder.GetTask('JCISTEM Laravel Scheduler')
        if ($existing.GetInstances(0).Count -eq 0) { break }
        Start-Sleep -Seconds 2
    } while ((Get-Date) -lt $deadline)
    if ($existing.GetInstances(0).Count -gt 0) { throw 'The existing scheduler run has not finished; repair left it running.' }
    & (Join-Path $projectRoot 'scripts/install-windows-scheduler.ps1') -RunAsUser $RunAsUser
    @{status='success'; finished_at=(Get-Date).ToString('o')} | ConvertTo-Json | Set-Content -LiteralPath $receiptPath
} catch {
    $folder.GetTask('JCISTEM Laravel Scheduler').Enabled = $wasEnabled
    @{status='failed'; message=$_.Exception.Message; finished_at=(Get-Date).ToString('o')} | ConvertTo-Json | Set-Content -LiteralPath $receiptPath
    exit 1
}
