param(
    [ValidateRange(1, 65535)][int] $Port = 8000,
    [switch] $Background,
    [switch] $WarmUp
)

$ErrorActionPreference = 'Stop'
$projectRoot = (Resolve-Path (Join-Path $PSScriptRoot '..')).Path
$php = 'C:\xampp\php\php.exe'
if (-not (Test-Path -LiteralPath $php -PathType Leaf)) {
    $php = (Get-Command php -ErrorAction Stop).Source
}
$portProbe = [System.Net.Sockets.TcpListener]::new([System.Net.IPAddress]::Loopback, $Port)
try { $portProbe.Start() }
catch { throw "Port $Port is already in use. Stop its existing development server first, or choose -Port." }
finally { $portProbe.Stop() }
$arguments = @(
    '-d', 'opcache.enable_cli=1',
    '-d', 'opcache.validate_timestamps=1',
    '-d', 'opcache.revalidate_freq=0',
    '-S', "127.0.0.1:$Port",
    '-t', (Join-Path $projectRoot 'public'),
    (Join-Path $projectRoot 'server.php')
)

if (-not $Background) {
    Push-Location $projectRoot
    try { & $php @arguments; $serverResult = $LASTEXITCODE }
    finally { Pop-Location }
    exit $serverResult
}

$logDirectory = Join-Path $projectRoot 'storage\logs'
$stamp = Get-Date -Format 'yyyyMMdd-HHmmss'
$quotedArguments = $arguments | ForEach-Object { '"' + $_ + '"' }
$process = Start-Process -FilePath $php -ArgumentList $quotedArguments -WorkingDirectory $projectRoot `
    -WindowStyle Hidden -PassThru `
    -RedirectStandardOutput (Join-Path $logDirectory "local-server-$stamp.stdout.log") `
    -RedirectStandardError (Join-Path $logDirectory "local-server-$stamp.stderr.log")
$ready = $false
$deadline = (Get-Date).AddSeconds(15)
do {
    if ($process.HasExited) { throw "The local server did not start. Check storage\logs\local-server-$stamp.stderr.log." }
    $connection = [System.Net.Sockets.TcpClient]::new()
    try { $connection.Connect('127.0.0.1', $Port); $ready = $true }
    catch { Start-Sleep -Milliseconds 250 }
    finally { $connection.Dispose() }
} until ($ready -or (Get-Date) -ge $deadline)
if (-not $ready) { throw "The local server has not started listening. Check storage\logs\local-server-$stamp.stderr.log." }

if ($WarmUp) {
    foreach ($path in @('/login', '/')) {
        $response = Invoke-WebRequest -UseBasicParsing -Uri "http://127.0.0.1:$Port$path" -TimeoutSec 60
        if ($response.StatusCode -ne 200) { throw "Local server warm-up failed for $path." }
    }
}
Write-Output "Local server ready: http://localhost:$Port (PID $($process.Id))."
Write-Output 'PHP checks source changes on every request; global PHP settings were not changed.'
