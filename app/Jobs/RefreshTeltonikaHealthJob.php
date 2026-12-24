<?php

namespace App\Jobs;

use App\Services\TeltonikaSmsClient;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use Illuminate\Queue\Middleware\WithoutOverlapping;

class RefreshTeltonikaHealthJob implements ShouldQueue
{
    use Queueable;

    public int $tries = 1;
    public int $timeout = 45;

    public function __construct()
    {
        $this->onQueue((string) config('teltonika.queue', 'teltonika-sms'));
    }

    /**
     * @return array<int, object>
     */
    public function middleware(): array
    {
        return [
            (new WithoutOverlapping('teltonika-health'))->dontRelease()->expireAfter(60),
        ];
    }

    public function handle(TeltonikaSmsClient $client): void
    {
        $client->refreshHealthCache();
    }
}
