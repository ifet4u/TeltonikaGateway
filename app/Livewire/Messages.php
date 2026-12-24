<?php

namespace App\Livewire;

use App\Jobs\PollTeltonikaSmsJob;
use App\Jobs\SendTeltonikaSmsJob;
use App\Models\SmsIncoming;
use App\Models\SmsOutgoing;
use App\Services\SmsEncoding;
use App\Services\TeltonikaSmsClient;
use Illuminate\View\View;
use Livewire\Attributes\Title;
use Livewire\Attributes\Url;
use Livewire\Component;
use Livewire\WithPagination;

#[Title('Poruke')]
class Messages extends Component
{
    use WithPagination;

    #[Url]
    public string $tab = 'incoming';

    public string $search = '';
    public string $statusFilter = '';
    public string $clientFilter = '';

    // Send form
    public string $sendTo = '';
    public string $sendBody = '';

    // Modal / detalji
    public ?array $inspectPayload = null;

    public ?string $flashMessage = null;
    public string $flashType = 'ok';

    public function updatedSearch(): void
    {
        $this->resetPage();
    }

    public function updatedStatusFilter(): void
    {
        $this->resetPage();
    }

    public function updatedClientFilter(): void
    {
        $this->resetPage();
    }

    public function setTab(string $tab): void
    {
        $this->tab = in_array($tab, ['incoming', 'outgoing', 'send'], true) ? $tab : 'incoming';
        $this->resetPage();
        $this->inspectPayload = null;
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

    public function sendSms(): void
    {
        $this->validate([
            'sendTo' => ['required', 'string', 'max:32'],
            'sendBody' => ['required', 'string', 'min:1', 'max:670'],
        ], [
            'sendTo.required' => 'Unesi broj telefona primaoca.',
            'sendBody.required' => 'Unesi tekst poruke.',
        ]);

        $recipient = SmsEncoding::normalizePhone($this->sendTo);
        if (! SmsEncoding::isValidE164($recipient)) {
            $this->addError('sendTo', __('Invalid phone number format. Use E.164 (e.g. +15551234567).'));

            return;
        }

        $analysis = SmsEncoding::analyze($this->sendBody);

        $sms = SmsOutgoing::query()->create([
            'client_app' => 'admin-ui',
            'recipient' => $recipient,
            'body' => $this->sendBody,
            'encoding' => $analysis['encoding'],
            'segments' => $analysis['segments'],
            'status' => SmsOutgoing::STATUS_PENDING,
            'attempts' => 0,
        ]);

        SendTeltonikaSmsJob::dispatch($sms->id);

        $this->reset('sendTo', 'sendBody');
        $this->tab = 'outgoing';
        $this->flashType = 'ok';
        $this->flashMessage = "SMS #{$sms->id} je dodat u red za slanje ({$analysis['encoding']}, {$analysis['segments']} seg.).";
    }

    public function retryOutgoing(int $id): void
    {
        $sms = SmsOutgoing::query()->find($id);
        if (! $sms || ! in_array($sms->status, [SmsOutgoing::STATUS_FAILED, SmsOutgoing::STATUS_UNCERTAIN], true)) {
            return;
        }

        $sms->update([
            'status' => SmsOutgoing::STATUS_PENDING,
            'error' => null,
        ]);

        SendTeltonikaSmsJob::dispatch($sms->id);

        $this->flashType = 'ok';
        $this->flashMessage = "SMS #{$sms->id} je ponovo ubačen u red za slanje.";
    }

    public function deleteIncoming(int $id): void
    {
        SmsIncoming::query()->whereKey($id)->delete();
        $this->flashType = 'ok';
        $this->flashMessage = "Primljena poruka #{$id} je obrisana iz baze.";
    }

    public function deleteOutgoing(int $id): void
    {
        SmsOutgoing::query()->whereKey($id)->delete();
        $this->flashType = 'ok';
        $this->flashMessage = "Odlazna poruka #{$id} je obrisana iz baze.";
    }

    public function inspectIncoming(int $id): void
    {
        $msg = SmsIncoming::query()->find($id);
        if ($msg) {
            $this->inspectPayload = [
                'title' => "Primljena poruka #{$msg->id}",
                'data' => $msg->raw_json ?: $msg->toArray(),
            ];
        }
    }

    public function inspectOutgoing(int $id): void
    {
        $msg = SmsOutgoing::query()->find($id);
        if ($msg) {
            $this->inspectPayload = [
                'title' => "Odlazna poruka #{$msg->id}",
                'data' => $msg->toArray(),
            ];
        }
    }

    public function closeInspect(): void
    {
        $this->inspectPayload = null;
    }

    public function render(): View
    {
        $incoming = null;
        $outgoing = null;

        if ($this->tab === 'incoming') {
            $q = SmsIncoming::query()->latest('id');
            if (trim($this->search) !== '') {
                $term = '%'.trim($this->search).'%';
                $q->where(fn ($sub) => $sub->where('sender', 'like', $term)->orWhere('body', 'like', $term));
            }
            $incoming = $q->paginate(15);
        } elseif ($this->tab === 'outgoing') {
            $q = SmsOutgoing::query()->latest('id');
            if (trim($this->search) !== '') {
                $term = '%'.trim($this->search).'%';
                $q->where(fn ($sub) => $sub->where('recipient', 'like', $term)->orWhere('body', 'like', $term));
            }
            if ($this->statusFilter !== '') {
                $q->where('status', $this->statusFilter);
            }
            if ($this->clientFilter !== '') {
                $q->where('client_app', $this->clientFilter);
            }
            $outgoing = $q->paginate(15);
        }

        $clients = SmsOutgoing::query()
            ->select('client_app')
            ->distinct()
            ->orderBy('client_app')
            ->pluck('client_app');

        $encodingPreview = $this->sendBody !== '' ? SmsEncoding::analyze($this->sendBody) : [
            'encoding' => 'gsm7',
            'length' => 0,
            'segments' => 0,
            'per_segment' => 160,
        ];

        return view('livewire.messages', [
            'incoming' => $incoming,
            'outgoing' => $outgoing,
            'clients' => $clients,
            'encodingPreview' => $encodingPreview,
        ]);
    }
}
