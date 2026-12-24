<?php

namespace App\Jobs;

use App\Exceptions\TeltonikaException;
use App\Models\SmsOutgoing;
use App\Services\TeltonikaSmsClient;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use Illuminate\Support\Facades\Log;

class SendTeltonikaSmsJob implements ShouldQueue
{
    use Queueable;

    public int $tries = 3;
    public int $timeout = 30;

    /**
     * @var array<int, int>
     */
    public array $backoff = [10, 30, 90];

    public function __construct(public int $smsOutgoingId)
    {
        $this->onQueue((string) config('teltonika.queue', 'teltonika-sms'));
    }

    public function handle(TeltonikaSmsClient $client): void
    {
        $sms = SmsOutgoing::query()->find($this->smsOutgoingId);
        if (! $sms) {
            return;
        }

        // Ne dirati već poslate ili neizvesne poruke (sprečava duple SMS-ove!)
        if (in_array($sms->status, [SmsOutgoing::STATUS_SENT, SmsOutgoing::STATUS_UNCERTAIN], true)) {
            return;
        }

        $sms->update([
            'status' => SmsOutgoing::STATUS_SENDING,
            'attempts' => $sms->attempts + 1,
            'error' => null,
        ]);

        try {
            $client->withModemLock(
                fn () => $client->sendMessage($sms->recipient, $sms->body),
                lockSeconds: 30,
                waitSeconds: 20,
            );

            $sms->update([
                'status' => SmsOutgoing::STATUS_SENT,
                'sent_at' => now(),
                'error' => null,
            ]);
        } catch (TeltonikaException $e) {
            if ($e->category === 'uncertain') {
                // Read timeout nakon slanja -> NE raditi automatski retry!
                $sms->update([
                    'status' => SmsOutgoing::STATUS_UNCERTAIN,
                    'error' => $e->getMessage(),
                ]);
                Log::channel('teltonika_stack')->error('SMS označen kao uncertain (moguće već poslat)', [
                    'sms_id' => $sms->id,
                    'recipient' => $sms->recipient,
                    'error' => $e->getMessage(),
                ]);

                return;
            }

            if ($e->category === 'validation') {
                $sms->update([
                    'status' => SmsOutgoing::STATUS_FAILED,
                    'error' => $e->getMessage(),
                ]);

                return;
            }

            // Greška konekcije / auth pre slanja -> retry ako ima još pokušaja
            $hasMoreAttempts = $this->attempts() < $this->tries;
            $sms->update([
                'status' => $hasMoreAttempts ? SmsOutgoing::STATUS_PENDING : SmsOutgoing::STATUS_FAILED,
                'error' => $e->getMessage(),
            ]);

            if ($hasMoreAttempts) {
                throw $e;
            }
        } catch (\Throwable $e) {
            $hasMoreAttempts = $this->attempts() < $this->tries;
            $sms->update([
                'status' => $hasMoreAttempts ? SmsOutgoing::STATUS_PENDING : SmsOutgoing::STATUS_FAILED,
                'error' => $e->getMessage(),
            ]);

            if ($hasMoreAttempts) {
                throw $e;
            }
        }
    }

    public function failed(\Throwable $e): void
    {
        $sms = SmsOutgoing::query()->find($this->smsOutgoingId);
        if ($sms && $sms->status !== SmsOutgoing::STATUS_SENT && $sms->status !== SmsOutgoing::STATUS_UNCERTAIN) {
            $sms->update([
                'status' => SmsOutgoing::STATUS_FAILED,
                'error' => $e->getMessage(),
            ]);
        }
    }
}
