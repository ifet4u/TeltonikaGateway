# TeltonikaGateway — Agent Integration Guide

This guide explains how to connect any client app (**`.NET`**, **`Android`**, **`Laravel`**, **`Python`**, etc.) to **TeltonikaGateway**.

> **Rule:** Client apps never talk directly to the Teltonika router. All SMS traffic goes through this gateway using a dedicated **Sanctum Bearer token**.

---

## 1. Basics

- **API Base URL:** `{{API_BASE}}`
- **HTML docs:** `{{DOCS_URL}}`
- **Raw Markdown:** `{{MD_URL}}`
- **OpenAPI 3.1:** `{{OPENAPI_URL}}`
- **Format:** `application/json` (UTF-8)
- **Rate limit:** `60` requests/min per token (`HTTP 429` if exceeded)

---

## 2. Authentication

Each app gets its own Bearer token from the admin panel (*Tokens & Webhooks*):

```http
Authorization: Bearer <YOUR_CLIENT_TOKEN>
Accept: application/json
```

| Ability | Allowed endpoints |
|---|---|
| `sms:send` | `POST /sms/send` |
| `sms:read` | `GET /sms/outgoing/{id}`, `GET /sms/incoming` |
| `sms:health` | `GET /health` |
| `sms:admin` | Read outgoing messages for all clients (optional) |

Never commit tokens to git or bake admin tokens into mobile apps.

---

## 3. Queue-Based Sending (Async)

A Teltonika RUT240 modem can send **one SMS at a time**. Because of that, sending is queued:

1. `POST /sms/send` validates the message, saves it, pushes it to the `teltonika-sms` queue, and immediately returns **`HTTP 202 Accepted`** with an `id`.
2. A single worker sends messages one by one.
3. Poll `GET /sms/outgoing/{id}` if you need the final delivery result.

### Outgoing statuses

| Status | Meaning | Client action |
|---|---|---|
| `pending` | Waiting in queue (or scheduled for retry after a connection error before send) | Wait and check again |
| `sending` | Currently being sent via the modem | Wait |
| `sent` | Modem accepted the SMS (`sent_at` is set) | Done |
| `failed` | Validation error or retries exhausted (see `error`) | Report / fix input |
| `uncertain` | **Read timeout after sending the request to the router** — SMS may already be sent | **Do NOT retry automatically.** Flag for manual check to avoid duplicates. |

### Idempotency
Always send a unique `Idempotency-Key` header (e.g. a UUID) with `POST /sms/send`. Retrying the same request with the same key returns the existing row with `"duplicate": true` instead of sending a second SMS.

---

## 4. Phone Numbers & Encoding

- **Phone number (`to`):** Use E.164 format (e.g. `+15551234567`). If `TELTONIKA_DEFAULT_COUNTRY_CODE` is configured on the gateway, local numbers starting with `0` are converted automatically.
- **Message (`message`):** Max `670` characters.
  - **`gsm7`:** `160` chars per single SMS (`153` per segment when split).
  - **`ucs2`:** `70` chars per single SMS (`67` per segment when split) — triggered by non-GSM letters (Cyrillic, accented characters like `šđčćž`, emojis).

---

## 5. Endpoints

### 5.1. Send SMS — `POST /sms/send` (`sms:send`)

```http
POST {{API_BASE}}/sms/send
Authorization: Bearer <TOKEN>
Content-Type: application/json
Accept: application/json
Idempotency-Key: 550e8400-e29b-41d4-a716-446655440000

{
  "to": "+15551234567",
  "message": "Order #1024 is ready for pickup."
}
```

Response (`HTTP 202`):
```json
{
  "id": 42,
  "status": "pending",
  "recipient": "+15551234567",
  "encoding": "gsm7",
  "segments": 1
}
```

### 5.2. Check outgoing status — `GET /sms/outgoing/{id}` (`sms:read`)

Response (`HTTP 200`):
```json
{
  "id": 42,
  "client_app": "dotnet-app",
  "recipient": "+15551234567",
  "status": "sent",
  "encoding": "gsm7",
  "segments": 1,
  "attempts": 1,
  "error": null,
  "sent_at": "2026-12-24T09:15:10+00:00",
  "created_at": "2026-12-24T09:15:02+00:00"
}
```

### 5.3. Read incoming SMS — `GET /sms/incoming` (`sms:read`)

Incoming messages are stored centrally and never deleted by clients. Each client keeps its own `after_id` cursor so multiple apps can read every message independently.

Query parameters: `after_id` (default `0`), `limit` (`1..100`, default `50`), `sender` (optional exact filter).

Response (`HTTP 200`):
```json
{
  "data": [
    {
      "id": 101,
      "sender": "+15550000001",
      "body": "Sensor status: OK",
      "modem_id": "1-1",
      "received_at": "2026-12-24T09:12:00+00:00",
      "created_at": "2026-12-24T09:12:14+00:00"
    }
  ],
  "next_after_id": 101,
  "has_more": false
}
```

### 5.4. Health — `GET /health` (`sms:health`)

Returns cached gateway and router status (does not hit the modem on every call):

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
  "last_poll_at": "2026-12-24T09:14:40+00:00",
  "checked_at": "2026-12-24T09:14:00+00:00"
}
```

---

## 6. Optional Incoming Webhook

If configured in the admin panel, the gateway sends a `POST` request for every new incoming SMS:

```http
Content-Type: application/json
X-Webhook-Event: sms.received
X-Webhook-Timestamp: 1798099200
X-Webhook-Signature: <hex HMAC-SHA256 of "{timestamp}.{raw_body}" with SMS_WEBHOOK_SECRET>
```

Return `2xx` within `15s` (otherwise retried at `15s`, `60s`, `300s`). Messages always remain available via `GET /sms/incoming?after_id=...`.

---

## 7. Quick Examples

### cURL
```bash
curl -X POST "{{API_BASE}}/sms/send" \
  -H "Authorization: Bearer $SMS_TOKEN" \
  -H "Accept: application/json" \
  -H "Content-Type: application/json" \
  -H "Idempotency-Key: $(uuidgen)" \
  -d '{"to":"+15551234567","message":"Hello from cURL"}'
```

### Laravel / PHP
```php
Http::baseUrl(config('services.sms.url'))
    ->withToken(config('services.sms.token'))
    ->withHeaders(['Idempotency-Key' => (string) Str::uuid()])
    ->acceptJson()
    ->post('/sms/send', ['to' => '+15551234567', 'message' => 'Hello from Laravel'])
    ->throw();
```

### .NET (C#)
```csharp
using var req = new HttpRequestMessage(HttpMethod.Post, "{{API_BASE}}/sms/send");
req.Headers.Authorization = new AuthenticationHeaderValue("Bearer", token);
req.Headers.Add("Idempotency-Key", Guid.NewGuid().ToString());
req.Content = JsonContent.Create(new { to = "+15551234567", message = "Hello from .NET" });
var res = await client.SendAsync(req); // 202 Accepted
```

### Android (Kotlin / OkHttp)
```kotlin
val body = """{"to":"+15551234567","message":"Hello from Android"}"""
val req = Request.Builder()
    .url("{{API_BASE}}/sms/send")
    .header("Authorization", "Bearer $token")
    .header("Accept", "application/json")
    .header("Idempotency-Key", UUID.randomUUID().toString())
    .post(body.toRequestBody("application/json".toMediaType()))
    .build()
```
