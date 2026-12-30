$ErrorActionPreference = 'Stop'
$projectRoot = (Resolve-Path (Join-Path $PSScriptRoot '..')).Path
$report = [ordered]@{ checked_at = (Get-Date).ToString('o'); processes = @(); application_errors = @() }
try {
    foreach ($item in Get-CimInstance Win32_Process -Filter "Name='php.exe'") {
        $process = Get-Process -Id $item.ProcessId -ErrorAction SilentlyContinue
        $report.processes += [ordered]@{
            pid = $item.ProcessId; command = $item.CommandLine; created = $item.CreationDate
            cpu = $process.CPU; handles = $process.HandleCount
            threads = @($process.Threads | ForEach-Object {
                $reason = if ($_.ThreadState -eq 'Wait') { $_.WaitReason.ToString() } else { $null }
                @{ state = $_.ThreadState.ToString(); wait = $reason }
            })
        }
    }
    $report.application_errors = @(Get-WinEvent -FilterHashtable @{LogName='Application'; Level=2; StartTime=(Get-Date).AddMinutes(-30)} -MaxEvents 6 -ErrorAction SilentlyContinue | Select-Object TimeCreated,ProviderName,Id,Message)
} catch { $report.error = $_.Exception.Message }
$report | ConvertTo-Json -Depth 6 | Set-Content -LiteralPath (Join-Path $projectRoot 'storage/logs/scheduler-diagnostic.json')
