# Pokreće TeltonikaGateway (web server + 1 SMS queue worker + scheduler)
$ErrorActionPreference = "Stop"
$root = Split-Path -Parent $MyInvocation.MyCommand.Path

Write-Host "Pokrecem TeltonikaGateway iz $root..." -ForegroundColor Cyan

Start-Process powershell -ArgumentList "-NoExit", "-Command", "Set-Location '$root'; php artisan serve --host=0.0.0.0 --port=8000"
Start-Process powershell -ArgumentList "-NoExit", "-Command", "Set-Location '$root'; php artisan queue:work --queue=teltonika-sms --tries=3 --timeout=30 --sleep=2"
Start-Process powershell -ArgumentList "-NoExit", "-Command", "Set-Location '$root'; php artisan schedule:work"

Write-Host "Pokrenuto:" -ForegroundColor Green
Write-Host "  - Web & API:  http://localhost:8000"
Write-Host "  - Worker:     queue=teltonika-sms (1 proces)"
Write-Host "  - Scheduler:  polling + health + dnevni prune"
