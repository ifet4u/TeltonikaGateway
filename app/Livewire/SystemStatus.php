<?php

namespace App\Livewire;

use App\Jobs\PollTeltonikaSmsJob;
use App\Models\SmsIncoming;
use App\Models\SmsOutgoing;
use App\Services\TeltonikaSmsClient;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;
use Livewire\Attributes\Title;
use Livewire\Component;

#[Title('Sistem')]
class SystemStatus extends Component
{
    public ?string $flashMessage = null;
    public string $flashType = 'ok';
    public int $pruneDays = 365;

    public function refreshHealth(TeltonikaSmsClient $client): void
    {
        $snapshot = $client->refreshHealthCache();
        if ($snapshot['reachable']) {
            $this->flashType = 'ok';
            $this->flashMessage = 'Veza sa Teltonikom je uspešna i status je osvežen.';
        } else {
            $this->flashType = 'danger';
            $this->flashMessage = 'Greška pri povezivanju: '.$snapshot['error'];
        }
    }

    public function clearTokenCache(TeltonikaSmsClient $client): void
    {
        $client->clearTokenCache();
        $this->flashType = 'ok';
        $this->flashMessage = 'Keširani Bearer token je obrisan. Sledeći poziv će uzeti .env token ili se ponovo prijaviti.';
    }

    public function pollNow(TeltonikaSmsClient $client): void
    {
        try {
            $stats = (new PollTeltonikaSmsJob())->handle($client);
            $this->flashType = 'ok';
            $this->flashMessage = "Očitano: {$stats['fetched']} | Novih: {$stats['stored']} | Obrisano sa rutera: {$stats['deleted']}.";
        } catch (\Throwable $e) {
            $this->flashType = 'danger';
            $this->flashMessage = 'Greška pri očitavanju: '.$e->getMessage();
        }
    }

    public function pruneOld(): void
    {
        $days = max(1, min(3650, $this->pruneDays));
        Artisan::call('gateway:prune', ['--days' => $days]);
        $this->flashType = 'ok';
        $this->flashMessage = trim(Artisan::output());
    }

    public function render(TeltonikaSmsClient $client): View
    {
        $health = Cache::get(TeltonikaSmsClient::CACHE_HEALTH_KEY, []);
        $lastPoll = Cache::get(TeltonikaSmsClient::CACHE_LAST_POLL_KEY);
        $envToken = (string) config('teltonika.bearer_token', '');

        $maskedEnvToken = $envToken === ''
            ? 'Nije podešen (koristi auto /api/login)'
            : substr($envToken, 0, 6).'••••••'.substr($envToken, -4);

        return view('livewire.system-status', [
            'health' => $health,
            'lastPoll' => $lastPoll,
            'tokenSource' => $client->tokenSource(),
            'maskedEnvToken' => $maskedEnvToken,
            'pendingJobs' => DB::table('jobs')->count(),
            'failedJobs' => DB::table('failed_jobs')->count(),
            'incomingCount' => SmsIncoming::query()->count(),
            'outgoingCount' => SmsOutgoing::query()->count(),
        ]);
    }
}
