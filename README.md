# TeltonikaGateway

A small, self-hosted SMS gateway for **Teltonika RutOS** routers (tested on `RUT240`, firmware `RUT2_R_00.07.06.21`).

*Srpska verzija: [README.sr.md](README.sr.md)*

## What problem it solves

If you have several apps (e.g. a backend, a mobile app, and an internal tool) that all need to send and receive SMS through one Teltonika router, hitting the router directly causes trouble:

- Small routers like the RUT240 have **1 CPU core** and **~59 MB of RAM**, so concurrent requests slow them down.
- The RutOS login Bearer token expires after **299 seconds**.
- If two apps poll and delete incoming messages, one deletes messages before the other reads them.
- You should never put router admin credentials into mobile apps or expose the router to the internet.
- RutOS `00.07.06.21` has small quirks (e.g. `/send` expects `modem`, `/remove_messages` expects `modem_id` and `sms_id` as an array).

**TeltonikaGateway** sits in front of the router as a single proxy:

- **One session, one lock, one queue worker** talking to the router locally.
- **Per-app API tokens** (Laravel Sanctum) with scopes (`sms:send`, `sms:read`, `sms:health`, `sms:admin`).
- **Queued outgoing SMS** (`HTTP 202 Accepted`) with `Idempotency-Key` support and no blind retries on read timeouts (`uncertain` status prevents duplicate SMS).
- **Cursor-based incoming SMS** (`GET /api/v1/sms/incoming?after_id=0`) — every app reads all messages without deleting them from the gateway.
- **Optional HMAC-signed webhooks** for incoming messages.
- **Lightweight web admin panel** (Livewire 4, inline SVG charts, EN/SR language switcher, no Node build step).
- **Built-in public API docs** at `/docs`, `/docs/agents.md`, and `/docs/openapi.json` (no secrets exposed).
- **SQLite only** (WAL mode, cache, sessions, and queues — no Redis needed).

## Quick start (Docker)

Runs **FrankenPHP** (PHP 8.4) + one queue worker + scheduler from one shared image:

```bash
git clone https://github.com/ifet4u/TeltonikaGateway.git
cd TeltonikaGateway
cp .env.example .env
# Edit .env: set TELTONIKA_BASE_URL, TELTONIKA_PASSWORD, GATEWAY_ADMIN_EMAIL, GATEWAY_ADMIN_PASSWORD
./deploy.sh
```

On Windows with Docker Desktop, run `.\deploy.ps1`.

> **Docker networking tip:** mDNS names like `http://teltonika.local` usually do not resolve inside a standard Docker bridge network. Use the router's reserved LAN IP (for example `http://192.168.1.10`) in `TELTONIKA_BASE_URL`, or use `network_mode: host` on Linux.

> **HTTP vs HTTPS:** `.env.example` sets `SESSION_SECURE_COOKIE=true` (recommended behind HTTPS/Cloudflare). If you open the admin panel over plain HTTP on a local network, set `SESSION_SECURE_COOKIE=false`.

## Configuration (`.env`)

Key settings:

```env
APP_LOCALE=en                  # en | sr (users can also switch in the UI)
GATEWAY_PORT=8080

TELTONIKA_BASE_URL=http://192.168.1.10
TELTONIKA_BEARER_TOKEN=        # optional static token; auto-logs in if empty or 401
TELTONIKA_USERNAME=admin
TELTONIKA_PASSWORD=CHANGE_ME
TELTONIKA_MODEM_ID=1-1
TELTONIKA_DEFAULT_COUNTRY_CODE= # optional (e.g. +381, +49) to normalize local 0... numbers
TELTONIKA_POLL_SECONDS=20

GATEWAY_ADMIN_EMAIL=admin@example.com
GATEWAY_ADMIN_PASSWORD=CHANGE_ME
SMS_WEBHOOK_SECRET=            # optional HMAC-SHA256 secret for outgoing webhooks
```

## API overview

All endpoints require `Authorization: Bearer <TOKEN>`.

| Method | Endpoint | Scope | Description |
|---|---|---|---|
| `POST` | `/api/v1/sms/send` | `sms:send` | Queue an SMS (`202 Accepted`, optional `Idempotency-Key`) |
| `GET` | `/api/v1/sms/outgoing/{id}` | `sms:read` | Check status (`pending`, `sending`, `sent`, `failed`, `uncertain`) |
| `GET` | `/api/v1/sms/incoming?after_id=0` | `sms:read` | Read incoming SMS using cursor pagination |
| `GET` | `/api/v1/health` | `sms:health` | Cached router, signal, and queue status |

Full documentation is served directly by the app at:
- `/docs` (HTML)
- `/docs/agents.md` (raw Markdown, `?download=1` to download)
- `/docs/openapi.json` (OpenAPI 3.1)

## Useful commands

```bash
docker compose logs -f
docker compose exec app php artisan gateway:health
docker compose exec app php artisan gateway:poll
docker compose exec app php artisan gateway:token my-app
docker compose exec app php artisan gateway:prune --days=365
```

## Tested hardware

- **Teltonika RUT240** (`RUT2_R_00.07.06.21`, MeigLink SLM750-VE)

If you test it on another RutOS model (e.g. `RUT200`, `RUT950`, `RUTX`), feel free to open an issue or PR.

## Local development (without Docker)

```bash
composer install
cp .env.dev.example .env
php artisan key:generate
php artisan migrate --seed
php artisan serve
php artisan queue:work --queue=teltonika-sms --tries=3 --timeout=30 --sleep=2
php artisan schedule:work
```

Run tests with:

```bash
php artisan test
```

## License

[MIT](LICENSE)
