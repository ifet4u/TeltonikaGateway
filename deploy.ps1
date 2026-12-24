# Deploy TeltonikaGateway u Docker (FrankenPHP + SQLite, bez Redis-a)
$ErrorActionPreference = "Stop"
Set-Location (Split-Path -Parent $MyInvocation.MyCommand.Path)

if (-not (Get-Command docker -ErrorAction SilentlyContinue)) {
    throw "Docker nije instaliran na ovom računaru."
}

if ($env:SKIP_GIT_PULL -ne "1" -and (Test-Path ".git") -and (Get-Command git -ErrorAction SilentlyContinue)) {
    Write-Host "==> Povlačim najnoviji kod (git pull --ff-only)..." -ForegroundColor Cyan
    git pull --ff-only
    Write-Host "==> Aktivna verzija: $(git rev-parse --short HEAD)" -ForegroundColor Cyan
}

if (-not (Test-Path ".env")) {
    Copy-Item ".env.example" ".env"
    $keyBytes = New-Object byte[] 32
    [System.Security.Cryptography.RandomNumberGenerator]::Create().GetBytes($keyBytes)
    $appKey = "base64:" + [Convert]::ToBase64String($keyBytes)
    (Get-Content ".env") -replace '^APP_KEY=.*', "APP_KEY=$appKey" | Set-Content ".env" -Encoding UTF8
    Write-Host "Kreiran .env sa novim APP_KEY. Pre produkcije proveri TELTONIKA_BASE_URL (IP rutera) i lozinke." -ForegroundColor Yellow
}

Write-Host "==> Build Docker image-a..." -ForegroundColor Cyan
docker compose build --pull

Write-Host "==> Pokretanje kontejnera (app, worker, scheduler)..." -ForegroundColor Cyan
docker compose up -d --force-recreate --remove-orphans

Write-Host "==> Status servisa:" -ForegroundColor Green
docker compose ps

Write-Host "==> Prvi health check ka Teltoniki:" -ForegroundColor Cyan
docker compose exec -T app php artisan gateway:health
