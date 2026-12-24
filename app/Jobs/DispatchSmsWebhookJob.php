<?php

namespace App\Jobs;

use App\Models\SmsIncoming;
use App\Models\SmsWebhook;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use Illuminate\Support\Facades\Http;

class DispatchSmsWebhookJob implements ShouldQueue
{
    use Queueable;

    public int $tries = 3;
    public int $timeout = 20;

    /**
     * @var array<int, int>
     */
    public array $backoff = [15, 60, 300];

    public function __construct(
        public int $webhookId,
        public int $incomingId,
    ) {
        $this->onQueue((string) config('teltonika.queue', 'teltonika-sms'));
    }

    public function handle(): void
    {
        $webhook = SmsWebhook::query()->find($this->webhookId);
        $incoming = SmsIncoming::query()->find($this->incomingId);

        if (! $webhook || ! $webhook->is_active || ! $incoming) {
            return;
        }

        $timestamp = (string) now()->timestamp;
        $payload = [
            'event' => 'sms.received',
            'id' => $incoming->id,
            'sender' => $incoming->sender,
            'body' => $incoming->body,
            'modem_id' => $incoming->modem_id,
            'received_at' => $incoming->received_at?->toIso8601String(),
        ];

        $rawBody = json_encode($payload, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) ?: '{}';
        $headers = [
            'Content-Type' => 'application/json',
            'X-Webhook-Timestamp' => $timestamp,
            'X-Webhook-Event' => 'sms.received',
        ];

        $secret = (string) config('teltonika.webhook_secret', '');
        if ($secret !== '') {
            $headers['X-Webhook-Signature'] = hash_hmac('sha256', $timestamp.'.'.$rawBody, $secret);
        }

        try {
            $response = Http::withHeaders($headers)
                ->connectTimeout(5)
                ->timeout(15)
                ->withBody($rawBody, 'application/json')
                ->post($webhook->url);

            $webhook->update([
                'last_status' => $response->status(),
                'last_error' => $response->successful() ? null : mb_substr($response->body(), 0, 500),
                'last_sent_at' => now(),
            ]);

            if (! $response->successful() && $this->attempts() < $this->tries) {
                $this->release($this->backoff[$this->attempts() - 1] ?? 60);
            }
        } catch (\Throwable $e) {
            $webhook->update([
                'last_status' => 0,
                'last_error' => mb_substr($e->getMessage(), 0, 500),
                'last_sent_at' => now(),
            ]);

            if ($this->attempts() < $this->tries) {
                throw $e;
            }
        }
    }
}
