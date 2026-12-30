$ErrorActionPreference = 'Stop'
$service = New-Object -ComObject Schedule.Service
$service.Connect()
$folder = $service.GetFolder('\')
$active = $folder.GetTask('JCISTEM Laravel Scheduler')
if (-not $active.Enabled -or $active.LastTaskResult -ne 0 -or $active.LastRunTime -lt (Get-Date).AddMinutes(-3)) {
    throw 'A recent successful framework scheduler run is required before disabling the old tasks.'
}
foreach ($name in @('JCISTEM Project Archive', 'JCISTEM PMS Reminders')) {
    try {
        $old = $folder.GetTask($name)
        $old.Enabled = $false
        Write-Output "$name disabled: $(-not $folder.GetTask($name).Enabled)"
    } catch {
        Write-Output "$name still needs Administrator access: $($_.Exception.Message)"
        exit 1
    }
}
