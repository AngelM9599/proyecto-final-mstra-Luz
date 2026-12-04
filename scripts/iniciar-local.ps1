$ErrorActionPreference = 'Stop'
$projectRoot = Split-Path $PSScriptRoot -Parent
$phpExe = Join-Path $env:LOCALAPPDATA 'Programs\PHP83\php.exe'
$pythonExe = (Get-Command python.exe).Source
foreach ($service in @(@{ Port=2121; Exe=$pythonExe; Args='"scripts\ftp_local.py"' }, @{ Port=8000; Exe=$phpExe; Args='-S 0.0.0.0:8000 -t public public/router.php' })) {
    $listener = Get-NetTCPConnection -State Listen -LocalPort $service.Port -ErrorAction SilentlyContinue
    if (!$listener) {
        Start-Process -FilePath $service.Exe -ArgumentList $service.Args -WorkingDirectory $projectRoot -WindowStyle Hidden -RedirectStandardOutput (Join-Path $projectRoot ".runtime\service-$($service.Port).log") -RedirectStandardError (Join-Path $projectRoot ".runtime\service-$($service.Port)-error.log")
    }
}
Write-Host 'Sistema: http://localhost:8000 | FTP local: 127.0.0.1:2121'
