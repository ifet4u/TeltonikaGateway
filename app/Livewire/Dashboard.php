<?php

namespace App\Livewire;

use App\Jobs\PollTeltonikaSmsJob;
use App\Models\SmsIncoming;
use App\Models\SmsOutgoing;
use App\Services\TeltonikaSmsClient;
use Carbon\Carbon;
use Illuminate\Support\Facades\Cache;
use Illuminate\View\View;
use Livewire\Attributes\Title;
use Livewire\Component;

#[Title('Pregled')]
class Dashboard extends Component
{
    public ?string $flashMessage = null;
    public string $flashType = 'ok';

    public function pollNow(TeltonikaSmsClient $client): void
    {
        try {
            $stats = (new PollTeltonikaSmsJob())->handle($client);
            $this->flashType = 'ok';
            $this->flashMessage = "Očitavanje završeno: pročitano {$stats['fetched']}, novih {$stats['stored']}, obrisano sa rutera {$stats['deleted']}.";
        } catch (\Throwable $e) {
            $this->flashType = 'danger';
            $this->flashMessage = 'Greška pri očitavanju: '.$e->getMessage();
        }
    }

    public function refreshHealth(TeltonikaSmsClient $client): void
    {
        $snapshot = $client->refreshHealthCache();
        if ($snapshot['reachable']) {
            $this->flashType = 'ok';
            $this->flashMessage = 'Status rutera uspešno osvežen.';
        } else {
            $this->flashType = 'danger';
            $this->flashMessage = 'Ruter nije dostupan: '.$snapshot['error'];
        }
    }

    public function render(): View
    {
        $health = Cache::get(TeltonikaSmsClient::CACHE_HEALTH_KEY, []);
        $lastPoll = Cache::get(TeltonikaSmsClient::CACHE_LAST_POLL_KEY);

        // Poslednjih 14 dana — ulazne vs izlazne SMS poruke za SVG grafik
        $days = collect(range(13, 0))->map(fn (int $ago): Carbon => now()->subDays($ago)->startOfDay());
        $from = $days->first();

        $inCounts = SmsIncoming::query()
            ->where('created_at', '>=', $from)
            ->get(['created_at'])
            ->groupBy(fn (SmsIncoming $m): string => $m->created_at->format('Y-m-d'))
            ->map->count();

        $outCounts = SmsOutgoing::query()
            ->where('created_at', '>=', $from)
            ->get(['created_at'])
            ->groupBy(fn (SmsOutgoing $m): string => $m->created_at->format('Y-m-d'))
            ->map->count();

        $dailyChart = $days->map(function (Carbon $day) use ($inCounts, $outCounts): array {
            $key = $day->format('Y-m-d');

            return [
                'label' => $day->format('d.m'),
                'in' => (int) ($inCounts[$key] ?? 0),
                'out' => (int) ($outCounts[$key] ?? 0),
            ];
        })->all();

        $maxDaily = max(1, collect($dailyChart)->flatMap(fn (array $d): array => [$d['in'], $d['out']])->max());

        // Donut breakdown odlaznih poruka
        $statusCounts = [
            'sent' => SmsOutgoing::query()->where('status', SmsOutgoing::STATUS_SENT)->count(),
            'pending' => SmsOutgoing::query()->whereIn('status', [SmsOutgoing::STATUS_PENDING, SmsOutgoing::STATUS_SENDING])->count(),
            'failed' => SmsOutgoing::query()->where('status', SmsOutgoing::STATUS_FAILED)->count(),
            'uncertain' => SmsOutgoing::query()->where('status', SmsOutgoing::STATUS_UNCERTAIN)->count(),
        ];
        $statusTotal = array_sum($statusCounts);

        // Signal bar procenat (-110 dBm = 0%, -50 dBm = 100%)
        $signalDbm = isset($health['modem']['signal']) && is_numeric($health['modem']['signal'])
            ? (int) $health['modem']['signal']
            : null;
        $signalPct = $signalDbm !== null ? max(0, min(100, (int) round(($signalDbm + 110) * 100 / 60))) : 0;

        return view('livewire.dashboard', [
            'health' => $health,
            'lastPoll' => $lastPoll ? Carbon::parse($lastPoll) : null,
            'incomingTotal' => SmsIncoming::query()->count(),
            'incomingToday' => SmsIncoming::query()->whereDate('created_at', today())->count(),
            'outgoingTotal' => $statusTotal,
            'outgoingToday' => SmsOutgoing::query()->whereDate('created_at', today())->count(),
            'statusCounts' => $statusCounts,
            'statusTotal' => $statusTotal,
            'dailyChart' => $dailyChart,
            'maxDaily' => $maxDaily,
            'signalDbm' => $signalDbm,
            'signalPct' => $signalPct,
            'recentIncoming' => SmsIncoming::query()->latest('id')->limit(5)->get(),
            'recentOutgoing' => SmsOutgoing::query()->latest('id')->limit(5)->get(),
        ]);
    }
}
