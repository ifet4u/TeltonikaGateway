<?php

namespace App\Console\Commands;

use App\Models\SmsIncoming;
use App\Models\SmsOutgoing;
use Illuminate\Console\Command;

class GatewayPruneCommand extends Command
{
    protected $signature = 'gateway:prune {--days= : Broj dana retencije (podrazumevano iz .env)}';
    protected $description = 'Briše stare primljene i poslate SMS zapise iz lokalne baze.';

    public function handle(): int
    {
        $days = (int) ($this->option('days') ?: config('teltonika.retention_days', 365));
        $cutoff = now()->subDays(max(1, $days));

        $deletedIn = SmsIncoming::query()->where('created_at', '<', $cutoff)->delete();
        $deletedOut = SmsOutgoing::query()
            ->where('created_at', '<', $cutoff)
            ->whereIn('status', [SmsOutgoing::STATUS_SENT, SmsOutgoing::STATUS_FAILED])
            ->delete();

        $this->info("Obrisano starijih od {$days} dana -> Primljene: {$deletedIn}, Poslate: {$deletedOut}");

        return self::SUCCESS;
    }
}
