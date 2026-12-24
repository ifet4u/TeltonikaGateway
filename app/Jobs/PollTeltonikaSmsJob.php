<?php

namespace App\Jobs;

use App\Models\SmsIncoming;
use App\Models\SmsWebhook;
use App\Services\TeltonikaSmsClient;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use Illuminate\Queue\Middleware\WithoutOverlapping;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

class PollTeltonikaSmsJob implements ShouldQueue
{
    use Queueable;

    public int $tries = 1;
    public int $timeout = 45;

    public function __construct(public bool $deleteAfterStore = true)
    {
        $this->onQueue((string) config('teltonika.queue', 'teltonika-sms'));
    }

    /**
     * @return array<int, object>
     */
    public function middleware(): array
    {
        return [
            (new WithoutOverlapping('teltonika-poll'))->dontRelease()->expireAfter(60),
        ];
    }

    /**
     * @return array{fetched: int, stored: int, deleted: int}
     */
    public function handle(TeltonikaSmsClient $client): array
    {
        $stats = ['fetched' => 0, 'stored' => 0, 'deleted' => 0];

        $messages = $client->withModemLock(
            fn (): array => $client->listMessages(),
            lockSeconds: 30,
            waitSeconds: 15,
        );

        $stats['fetched'] = count($messages);
        Cache::put(TeltonikaSmsClient::CACHE_LAST_POLL_KEY, now()->toIso8601String(), 86400);

        if ($messages === []) {
            return $stats;
        }

        $newRecords = [];
        $idsToDelete = [];

        DB::transaction(function () use ($messages, $client, &$newRecords, &$idsToDelete): void {
            foreach ($messages as $msg) {
                $sender = trim((string) ($msg['sender'] ?? 'unknown'));
                $body = (string) ($msg['message'] ?? '');
                $rawDate = isset($msg['date']) ? (string) $msg['date'] : null;
                $modemId = (string) ($msg['modem_id'] ?? $client->modemId());
                $smsId = isset($msg['id']) ? (string) $msg['id'] : null;

                $dedupeHash = hash('sha256', $sender.'|'.($rawDate ?? '').'|'.$body);

                $record = SmsIncoming::firstOrCreate(
                    ['dedupe_hash' => $dedupeHash],
                    [
                        'modem_id' => $modemId,
                        'teltonika_id' => $smsId,
                        'sender' => $sender,
                        'body' => $body,
                        'device_date_raw' => $rawDate,
                        'received_at' => TeltonikaSmsClient::parseDeviceDate($rawDate) ?? now(),
                        'raw_json' => $msg,
                    ],
                );

                if ($record->wasRecentlyCreated) {
                    $newRecords[] = $record;
                }

                if ($smsId !== null && $smsId !== '') {
                    $idsToDelete[] = $smsId;
                }
            }
        });

        $stats['stored'] = count($newRecords);

        // Tek nakon uspešnog DB commit-a brišemo poruke sa rutera u jednom batch pozivu!
        if ($this->deleteAfterStore && $idsToDelete !== []) {
            try {
                $client->withModemLock(
                    fn () => $client->deleteMessages($idsToDelete),
                    lockSeconds: 30,
                    waitSeconds: 15,
                );
                $stats['deleted'] = count($idsToDelete);
            } catch (\Throwable $e) {
                Log::channel('teltonika_stack')->warning('SMS sačuvan u bazu, ali brisanje sa Teltonike nije uspelo', [
                    'ids' => $idsToDelete,
                    'error' => $e->getMessage(),
                ]);
            }
        }

        // Dispatch internih webhook-ova samo za novopristigle poruke
        if ($newRecords !== []) {
            $webhooks = SmsWebhook::query()->where('is_active', true)->get();
            foreach ($newRecords as $incoming) {
                foreach ($webhooks as $webhook) {
                    DispatchSmsWebhookJob::dispatch($webhook->id, $incoming->id);
                }
            }
        }

        return $stats;
    }
}
