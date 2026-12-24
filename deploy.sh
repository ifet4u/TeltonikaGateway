#!/usr/bin/env bash
set -euo pipefail

cd "$(dirname "$0")"

echo "==> TeltonikaGateway Docker Deploy"

if ! command -v docker >/dev/null 2>&1; then
    echo "GRESKA: docker nije instaliran." >&2
    exit 1
fi

if ! docker compose version >/dev/null 2>&1; then
    echo "GRESKA: docker compose v2 nije dostupan." >&2
    exit 1
fi

# 0. Povuci najnoviju verziju koda iz Git-a (preskoči sa SKIP_GIT_PULL=1)
if [ "${SKIP_GIT_PULL:-0}" != "1" ] && [ -d .git ] && command -v git >/dev/null 2>&1; then
    BEFORE_COMMIT="$(git rev-parse --short HEAD 2>/dev/null || echo 'unknown')"
    echo "==> Povlačim najnoviji kod (git pull --ff-only)... [trenutno: ${BEFORE_COMMIT}]"
    git pull --ff-only
    AFTER_COMMIT="$(git rev-parse --short HEAD 2>/dev/null || echo 'unknown')"
    echo "==> Aktivna verzija koda: ${AFTER_COMMIT}"
fi

# 1. Pripremi .env ako ne postoji
if [ ! -f .env ]; then
    echo "==> .env ne postoji, kopiram .env.example..."
    cp .env.example .env

    # Generiši APP_KEY bez oslanjanja na lokalni PHP
    APP_KEY="base64:$(openssl rand -base64 32)"
    if grep -q '^APP_KEY=' .env; then
        sed -i "s|^APP_KEY=.*|APP_KEY=${APP_KEY}|" .env
    else
        echo "APP_KEY=${APP_KEY}" >> .env
    fi

    echo "NOTE: Review TELTONIKA_BASE_URL, TELTONIKA_PASSWORD and GATEWAY_ADMIN_PASSWORD in .env before production!"
    echo "DOCKER TIP: mDNS (.local) does not work across bridge networks; use the router's reserved LAN IP (e.g. http://192.168.1.10)."
fi

# 2. Proveri da APP_KEY postoji
if ! grep -q '^APP_KEY=base64:' .env; then
    APP_KEY="base64:$(openssl rand -base64 32)"
    sed -i "s|^APP_KEY=.*|APP_KEY=${APP_KEY}|" .env
    echo "==> Generisan novi APP_KEY u .env"
fi

# 3. Build i pokretanje (force-recreate da svi kontejneri preuzmu nov image i .env)
echo "==> Buildovanje Docker image-a (FrankenPHP + PHP 8.4 + SQLite)..."
docker compose build --pull

echo "==> Pokretanje kontejnera (app, worker, scheduler)..."
docker compose up -d --force-recreate --remove-orphans

# 4. Čekanje na healthcheck
echo "==> Proveravam health status..."
for i in $(seq 1 20); do
    STATUS="$(docker inspect -f '{{.State.Health.Status}}' teltonika-gateway-app 2>/dev/null || echo 'starting')"
    if [ "$STATUS" = "healthy" ]; then
        echo "==> app kontejner je HEALTHY."
        break
    fi
    sleep 2
done

docker compose ps

# 5. Osveži status Teltonike (ne prekida deploy ako je ruter trenutno ugašen)
echo "==> Pokrećem prvi health check ka Teltoniki..."
docker compose exec -T app php artisan gateway:health || echo "NAPOMENA: Teltonika trenutno nije dostupna (proveri mrežu / TELTONIKA_BASE_URL)."

PORT="$(grep -E '^GATEWAY_PORT=' .env 2>/dev/null | tail -n1 | cut -d= -f2 || true)"
PORT="${PORT:-8080}"
echo ""
echo "Deploy završen!"
echo "  Admin & API:   http://localhost:${PORT}"
echo "  Logovi:        docker compose logs -f"
echo "  Kreiraj token: docker compose exec app php artisan gateway:token dotnet"
