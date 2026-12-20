# Menghentikan seluruh PHP Built-in Server yang dijalankan oleh start-all.ps1
$pidFile = Join-Path $PSScriptRoot "pids.json"

if (Test-Path $pidFile) {
    $entries = Get-Content $pidFile | ConvertFrom-Json
    foreach ($e in $entries) {
        Stop-Process -Id $e.pid -Force -ErrorAction SilentlyContinue
        Write-Host "Stopped $($e.name) (PID: $($e.pid))"
    }
    Remove-Item $pidFile -Force -ErrorAction SilentlyContinue
} else {
    Write-Host "File pids.json tidak ditemukan."
}
