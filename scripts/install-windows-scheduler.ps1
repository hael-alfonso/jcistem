param(
    [string] $RunAsUser = [Security.Principal.WindowsIdentity]::GetCurrent().Name
)

$ErrorActionPreference = 'Stop'
$taskName = 'JCISTEM Laravel Scheduler'
$projectRoot = (Resolve-Path (Join-Path $PSScriptRoot '..')).Path
$php = 'C:\xampp\php\php.exe'
$artisan = Join-Path $projectRoot 'artisan'

if (-not (Test-Path -LiteralPath $php -PathType Leaf) -or -not (Test-Path -LiteralPath $artisan -PathType Leaf)) {
    throw 'The XAMPP PHP executable or Laravel artisan file was not found.'
}

$service = New-Object -ComObject Schedule.Service
$service.Connect()
$folder = $service.GetFolder('\')
$task = $service.NewTask(0)
$task.RegistrationInfo.Description = 'Runs Laravel schedule:run every minute for JCISTEM timed jobs.'
$task.Settings.Enabled = $true
$task.Settings.StartWhenAvailable = $true
$task.Settings.DisallowStartIfOnBatteries = $false
$task.Settings.StopIfGoingOnBatteries = $false
$task.Settings.Priority = 4 # Normal CPU and memory priority; avoid starvation on busy local hosts.
$task.Settings.MultipleInstances = 2 # Ignore a new trigger while a prior run is active.
$task.Settings.ExecutionTimeLimit = 'PT5M'
$task.Principal.UserId = $RunAsUser
$task.Principal.LogonType = 2 # S4U: run when the user is signed out, without storing a password.
$task.Principal.RunLevel = 0

$trigger = $task.Triggers.Create(1) # One-time trigger with an indefinite repetition pattern.
$trigger.StartBoundary = (Get-Date).AddMinutes(1).ToString('yyyy-MM-ddTHH:mm:ss')
$trigger.Repetition.Interval = 'PT1M'

$action = $task.Actions.Create(0)
$action.Path = $php
$action.Arguments = '-d opcache.enable_cli=1 -d opcache.validate_timestamps=1 -d opcache.revalidate_freq=0 artisan schedule:run --no-interaction'
$action.WorkingDirectory = $projectRoot

try {
    $registered = $folder.RegisterTaskDefinition($taskName, $task, 6, $RunAsUser, $null, 2)
} catch {
    throw "Windows could not register the scheduler for $RunAsUser. Run this installer from PowerShell as Administrator and ensure the account has Log on as a batch job rights. Existing tasks were left enabled. Details: $($_.Exception.Message)"
}
$startedAt = Get-Date
$registered.Run($null) | Out-Null

# Allow the first PHP/DB startup to finish within the task's five-minute limit.
# Subsequent runs usually finish much sooner. Never retire the old tasks early.
$deadline = (Get-Date).AddMinutes(6)
do {
    Start-Sleep -Seconds 2
    $registered = $folder.GetTask($taskName)
} while (($registered.LastRunTime -lt $startedAt.AddSeconds(-2) -or $registered.State -eq 4 -or $registered.LastTaskResult -eq 267009) -and (Get-Date) -lt $deadline)

if ($registered.LastRunTime -lt $startedAt.AddSeconds(-2) -or $registered.State -eq 4 -or $registered.LastTaskResult -ne 0) {
    throw "The scheduler task was created, but its test run did not finish successfully. Last result: $($registered.LastTaskResult). Existing tasks were left enabled."
}

foreach ($oldTask in @('JCISTEM Project Archive', 'JCISTEM PMS Reminders')) {
    $existing = Get-ScheduledTask -TaskName $oldTask -ErrorAction SilentlyContinue
    if ($existing) {
        Disable-ScheduledTask -TaskName $oldTask -ErrorAction Stop | Out-Null
    }
}

Write-Output "Scheduler installed and test run succeeded: $taskName (every minute, account: $RunAsUser)."
Write-Output 'The old standalone archive and reminder tasks are disabled to avoid duplicate runs.'
