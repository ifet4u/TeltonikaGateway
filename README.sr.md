# TeltonikaGateway

Jednostavan SMS gateway za **Teltonika RutOS** rutere (testirano na `RUT240`, firmware `RUT2_R_00.07.06.21`).

*English version: [README.md](README.md)*

## Koji problem rešava

Kada više aplikacija (npr. backend, mobilna aplikacija, interni alati) treba da šalje i prima SMS preko jednog Teltonika rutera, direktan pristup ruteru pravi probleme:

- Mali ruteri poput RUT240 imaju **1 CPU jezgro** i **~59 MB RAM-a**, pa više paralelnih zahteva lako zaguši uređaj.
- RutOS login Bearer token ističe posle **299 sekundi**.
- Ako više aplikacija čita i briše primljene poruke, jedna obriše poruku pre nego što druga stigne da je pročita.
- Lozinka rutera ne sme da stoji u mobilnim aplikacijama niti ruter treba izlagati internetu.
- Firmver `00.07.06.21` ima sitne specifičnosti (npr. `/send` traži ključ `modem`, a `/remove_messages` traži `modem_id` i `sms_id` kao niz).

**TeltonikaGateway** stoji ispred rutera kao jedan lokalni proxy:

- **Jedna sesija, jedan lock i jedan queue worker** komuniciraju sa ruterom.
- **Posebni API tokeni po aplikaciji** (Laravel Sanctum) sa dozvolama (`sms:send`, `sms:read`, `sms:health`, `sms:admin`).
- **Slanje preko reda čekanja (queue)** (`HTTP 202 Accepted`), podrška za `Idempotency-Key` i status `uncertain` kod read timeout-a (bez slepog ponovnog slanja duplih SMS-ova).
- **Čitanje primljenih poruka preko cursor-a** (`GET /api/v1/sms/incoming?after_id=0`) — svaka aplikacija vidi svaku poruku bez brisanja.
- **Opcioni HMAC potpisani webhook-ovi** za novoprimljene poruke.
- **Lagani web admin panel** (Livewire 4, inline SVG grafike, `EN | SR` izbor jezika, bez Node build-a).
- **Ugrađena javna dokumentacija** na `/docs`, `/docs/agents.md` i `/docs/openapi.json` (bez lozinki i tokena).
- **Samo SQLite** (`WAL`, keš, sesije i queue — bez Redis-a).

## Brzo pokretanje (Docker)

```bash
git clone https://github.com/ifet4u/TeltonikaGateway.git
cd TeltonikaGateway
cp .env.example .env
# Uredi .env: TELTONIKA_BASE_URL, TELTONIKA_PASSWORD, GATEWAY_ADMIN_EMAIL, GATEWAY_ADMIN_PASSWORD, APP_LOCALE=sr
./deploy.sh
```

> **Napomena za Docker mrežu:** mDNS (`http://teltonika.local`) ne prolazi kroz standardni Docker bridge. U `TELTONIKA_BASE_URL` stavi rezervisanu LAN IP adresu rutera (npr. `http://192.168.1.10`), ili na Linuxu koristi `network_mode: host`.

> **HTTP vs HTTPS:** u `.env.example` je `SESSION_SECURE_COOKIE=true` (preporučeno za HTTPS/Cloudflare). Ako panel otvaraš preko običnog HTTP-a u lokalnoj mreži, postavi `SESSION_SECURE_COOKIE=false`.

## API pregled

Svi pozivi traže `Authorization: Bearer <TOKEN>`.

| Metod | Ruta | Dozvola | Opis |
|---|---|---|---|
| `POST` | `/api/v1/sms/send` | `sms:send` | Ubaci SMS u queue (`202 Accepted`, opcioni `Idempotency-Key`) |
| `GET` | `/api/v1/sms/outgoing/{id}` | `sms:read` | Provera statusa (`pending`, `sending`, `sent`, `failed`, `uncertain`) |
| `GET` | `/api/v1/sms/incoming?after_id=0` | `sms:read` | Lista primljenih poruka (cursor paginacija) |
| `GET` | `/api/v1/health` | `sms:health` | Keširani status rutera, signala i queue-a |

## Korisne komande

```bash
docker compose logs -f
docker compose exec app php artisan gateway:health
docker compose exec app php artisan gateway:poll
docker compose exec app php artisan gateway:token moja-app
docker compose exec app php artisan gateway:prune --days=365
```

## Testovi

```bash
php artisan test
```

## Licenca

[MIT](LICENSE)
