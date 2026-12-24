# TeltonikaGateway — Uputstvo za agente i integraciju klijenata

Ovo uputstvo objašnjava kako da povežeš bilo koju klijentsku aplikaciju (**`.NET`**, **`Android`**, **`Laravel`**, **`Python`**, itd.) sa **TeltonikaGateway** servisom.

> **Pravilo:** Klijentske aplikacije nikada ne komuniciraju direktno sa Teltonika ruterom. Sav SMS saobraćaj ide preko ovog gateway-a pomoću sopstvenog **Sanctum Bearer tokena**.

---

## 1. Osnovne informacije

- **API Base URL:** `{{API_BASE}}`
- **HTML dokumentacija:** `{{DOCS_URL}}`
- **Raw Markdown:** `{{MD_URL}}`
- **OpenAPI 3.1:** `{{OPENAPI_URL}}`
- **Format:** `application/json` (UTF-8)
- **Rate limit:** `60` zahteva/min po tokenu (`HTTP 429` ako se prekorači)

---

## 2. Autentifikacija

Svaka aplikacija dobija zaseban Bearer token iz admin panela (*Tokeni i Webhook-ovi*):

```http
Authorization: Bearer <YOUR_CLIENT_TOKEN>
Accept: application/json
```

| Dozvola | Dozvoljeni endpoint-i |
|---|---|
| `sms:send` | `POST /sms/send` |
| `sms:read` | `GET /sms/outgoing/{id}`, `GET /sms/incoming` |
| `sms:health` | `GET /health` |
| `sms:admin` | Pregled odlaznih poruka svih klijenata (opciono) |

Nikada ne ubacuj tokene u git niti admin tokene u mobilne aplikacije.

---

## 3. Asinhroni rad (Queue & statusi)

Teltonika RUT240 modem šalje **jedan SMS u trenutku**. Zato poruke idu kroz red čekanja:

1. `POST /sms/send` validira poruku, upisuje je u bazu, stavlja u `teltonika-sms` queue i odmah vraća **`HTTP 202 Accepted`** sa `id`.
2. Jedan worker šalje poruke serijski.
3. Ako ti treba konačan status, proveri `GET /sms/outgoing/{id}`.

### Statusi odlazne poruke

| Status | Značenje | Šta klijent radi |
|---|---|---|
| `pending` | U redu čekanja (ili čeka retry posle greške konekcije pre slanja) | Čeka i proverava ponovo |
| `sending` | Trenutno se šalje preko modema | Čeka |
| `sent` | Modem je potvrdio slanje (`sent_at` je popunjen) | Gotovo |
| `failed` | Validaciona greška ili iscrpljeni retry pokušaji (`error`) | Prijavi / proveri broj |
| `uncertain` | **Read timeout posle slanja zahteva ka ruteru** — SMS je možda već poslat | **NE radi automatski retry!** Proveri ručno da ne ode dupli SMS. |

### Idempotency
Uvek šalji jedinstven `Idempotency-Key` header (npr. UUID) uz `POST /sms/send`. Ako mreža prekine i ponoviš zahtev sa istim ključem, gateway vraća postojeći zapis sa `"duplicate": true` umesto da pošalje dupli SMS.

---

## 4. Formati brojeva i kodiranje teksta

- **Broj (`to`):** E.164 format (npr. `+381600000001`). Ako je u `.env` podešen `TELTONIKA_DEFAULT_COUNTRY_CODE` (npr. `+381`), lokalni brojevi koji počinju sa `0` automatski se konvertuju.
- **Tekst (`message`):** Max `670` znakova.
  - **`gsm7`:** `160` znakova za 1 SMS (`153` po segmentu za duže poruke).
  - **`ucs2`:** `70` znakova za 1 SMS (`67` po segmentu) — aktivira se ako poruka sadrži ćirilicu, `šđčćž` ili emoji.

---

## 5. Endpoint-i

### 5.1. Slanje SMS-a — `POST /sms/send` (`sms:send`)

```http
POST {{API_BASE}}/sms/send
Authorization: Bearer <TOKEN>
Content-Type: application/json
Accept: application/json
Idempotency-Key: 550e8400-e29b-41d4-a716-446655440000

{
  "to": "+381600000001",
  "message": "Porudzbina #1024 je spremna."
}
```

Odgovor (`HTTP 202`):
```json
{
  "id": 42,
  "status": "pending",
  "recipient": "+381600000001",
  "encoding": "gsm7",
  "segments": 1
}
```

### 5.2. Status poslate poruke — `GET /sms/outgoing/{id}` (`sms:read`)

Odgovor (`HTTP 200`):
```json
{
  "id": 42,
  "client_app": "dotnet-app",
  "recipient": "+381600000001",
  "status": "sent",
  "encoding": "gsm7",
  "segments": 1,
  "attempts": 1,
  "error": null,
  "sent_at": "2026-12-24T09:15:10+01:00",
  "created_at": "2026-12-24T09:15:02+01:00"
}
```

### 5.3. Čitanje primljenih poruka — `GET /sms/incoming` (`sms:read`)

Gateway čuva sve primljene poruke centralno i klijenti ih **ne brišu**. Svaka aplikacija pamti svoj `after_id` cursor pa sve vide svaku poruku bez konflikta.

Query parametri: `after_id` (default `0`), `limit` (`1..100`, default `50`), `sender` (opciono).

Odgovor (`HTTP 200`):
```json
{
  "data": [
    {
      "id": 101,
      "sender": "+381600000002",
      "body": "Status senzora: OK",
      "modem_id": "1-1",
      "received_at": "2026-12-24T09:12:00+01:00",
      "created_at": "2026-12-24T09:12:14+01:00"
    }
  ],
  "next_after_id": 101,
  "has_more": false
}
```

### 5.4. Health — `GET /health` (`sms:health`)

Vraća keširani status gateway-a i rutera:

```json
{
  "gateway": "ok",
  "teltonika_reachable": true,
  "modem_state": "Registered, home",
  "network_type": "GSM 900",
  "operator": "Example Mobile",
  "signal_dbm": -65,
  "outgoing_pending": 0,
  "outgoing_uncertain": 0,
  "outgoing_failed": 0,
  "last_poll_at": "2026-12-24T09:14:40+01:00",
  "checked_at": "2026-12-24T09:14:00+01:00"
}
```

---

## 6. Opcioni interni webhook

Ako je podešen u admin panelu, gateway šalje `POST` za svaku novu primljenu poruku:

```http
Content-Type: application/json
X-Webhook-Event: sms.received
X-Webhook-Timestamp: 1798099200
X-Webhook-Signature: <hex HMAC-SHA256 od "{timestamp}.{raw_body}" sa SMS_WEBHOOK_SECRET>
```

Odgovori sa `2xx` u roku od `15s` (inače retry na `15s`, `60s`, `300s`). Poruke ostaju dostupne i preko `GET /sms/incoming?after_id=...`.

---

## 7. Kratki primeri

### cURL
```bash
curl -X POST "{{API_BASE}}/sms/send" \
  -H "Authorization: Bearer $SMS_TOKEN" \
  -H "Accept: application/json" \
  -H "Content-Type: application/json" \
  -H "Idempotency-Key: $(uuidgen)" \
  -d '{"to":"+381600000001","message":"Test poruka"}'
```

### Laravel / PHP
```php
Http::baseUrl(config('services.sms.url'))
    ->withToken(config('services.sms.token'))
    ->withHeaders(['Idempotency-Key' => (string) Str::uuid()])
    ->acceptJson()
    ->post('/sms/send', ['to' => '+381600000001', 'message' => 'Test iz Laravel-a'])
    ->throw();
```

### .NET (C#)
```csharp
using var req = new HttpRequestMessage(HttpMethod.Post, "{{API_BASE}}/sms/send");
req.Headers.Authorization = new AuthenticationHeaderValue("Bearer", token);
req.Headers.Add("Idempotency-Key", Guid.NewGuid().ToString());
req.Content = JsonContent.Create(new { to = "+381600000001", message = "Test iz .NET-a" });
var res = await client.SendAsync(req); // 202 Accepted
```

### Android (Kotlin / OkHttp)
```kotlin
val body = """{"to":"+381600000001","message":"Test iz Android-a"}"""
val req = Request.Builder()
    .url("{{API_BASE}}/sms/send")
    .header("Authorization", "Bearer $token")
    .header("Accept", "application/json")
    .header("Idempotency-Key", UUID.randomUUID().toString())
    .post(body.toRequestBody("application/json".toMediaType()))
    .build()
```
