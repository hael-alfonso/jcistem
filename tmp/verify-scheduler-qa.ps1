$ErrorActionPreference = 'Stop'
$service = New-Object -ComObject Schedule.Service
$service.Connect()
$folder = $service.GetFolder('\')
foreach ($name in @('JCISTEM Laravel Scheduler', 'JCISTEM Project Archive', 'JCISTEM PMS Reminders')) {
    $task = $folder.GetTask($name)
    [PSCustomObject]@{Name=$name; Enabled=$task.Enabled; State=$task.State;
        LastResult=$task.LastTaskResult; LastRun=$task.LastRunTime.ToString('o'); NextRun=$task.NextRunTime.ToString('o');
        Interval=$task.Definition.Triggers.Item(1).Repetition.Interval; LogonType=$task.Definition.Principal.LogonType} | ConvertTo-Json -Compress
}
$resultPath = Join-Path $PSScriptRoot '..\storage\logs\scheduler-install-result.json'
if (Test-Path -LiteralPath $resultPath) { Get-Content -LiteralPath $resultPath }
