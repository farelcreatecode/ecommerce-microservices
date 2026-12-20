# Menjalankan keempat PHP Built-in Server secara bersamaan di Windows
$root = Split-Path -Parent $PSScriptRoot
$pidFile = Join-Path $PSScriptRoot "pids.json"

$servers = @(
    @{ name = "api-gateway"; port = 8000; dir = (Join-Path $root "api-gateway") },
    @{ name = "service-katalog"; port = 8001; dir = (Join-Path $root "service-katalog") },
    @{ name = "service-pesanan"; port = 8002; dir = (Join-Path $root "service-pesanan") },
    @{ name = "service-pembayaran"; port = 8003; dir = (Join-Path $root "service-pembayaran") }
)

$pids = @()
foreach ($s in $servers) {
    $proc = Start-Process -FilePath "php" -ArgumentList "-S", "localhost:$($s.port)", "index.php" -WorkingDirectory $s.dir -PassThru -WindowStyle Minimized
    $pids += @{ name = $s.name; port = $s.port; pid = $proc.Id }
    Write-Host "Started $($s.name) on http://localhost:$($s.port) (PID: $($proc.Id))"
}

$pids | ConvertTo-Json | Set-Content -Path $pidFile -Encoding UTF8
Write-Host ""
Write-Host "Dashboard tersedia di: http://localhost:8000"
Write-Host "Swagger UI tersedia di: http://localhost:8000/docs"
Write-Host "Untuk menghentikan semua server, jalankan: .\scripts\stop-all.ps1"
