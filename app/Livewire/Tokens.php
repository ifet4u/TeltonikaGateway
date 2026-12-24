<?php

namespace App\Livewire;

use App\Models\SmsWebhook;
use App\Models\User;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;
use Laravel\Sanctum\PersonalAccessToken;
use Livewire\Attributes\Title;
use Livewire\Component;

#[Title('Tokeni i Webhook-ovi')]
class Tokens extends Component
{
    public string $tokenName = '';

    /**
     * @var array<int, string>
     */
    public array $selectedAbilities = ['sms:send', 'sms:read', 'sms:health'];

    public ?string $plainTextToken = null;
    public ?string $createdTokenName = null;

    // Webhook forma
    public string $webhookClient = '';
    public string $webhookUrl = '';

    public ?string $flashMessage = null;
    public string $flashType = 'ok';

    public function createToken(): void
    {
        $this->validate([
            'tokenName' => ['required', 'string', 'max:64', 'regex:/^[a-zA-Z0-9._-]+$/'],
            'selectedAbilities' => ['required', 'array', 'min:1'],
        ], [
            'tokenName.required' => 'Unesi naziv aplikacije (npr. dotnet, android, laravel-1).',
            'tokenName.regex' => 'Naziv sme sadržati samo slova, brojeve, tačku, crticu i donju crtu.',
            'selectedAbilities.required' => 'Izaberi bar jednu dozvolu.',
        ]);

        $allowed = ['sms:send', 'sms:read', 'sms:health', 'sms:admin'];
        $abilities = array_values(array_intersect($this->selectedAbilities, $allowed));

        /** @var User $user */
        $user = Auth::user();
        $token = $user->createToken(trim($this->tokenName), $abilities);

        $this->plainTextToken = $token->plainTextToken;
        $this->createdTokenName = trim($this->tokenName);
        $this->tokenName = '';
        $this->selectedAbilities = ['sms:send', 'sms:read', 'sms:health'];

        $this->flashType = 'ok';
        $this->flashMessage = "Token za '{$this->createdTokenName}' je kreiran. Kopiraj ga odmah — više se neće prikazati.";
    }

    public function revokeToken(int $id): void
    {
        PersonalAccessToken::query()->whereKey($id)->delete();
        $this->flashType = 'ok';
        $this->flashMessage = 'Token je uspešno opozvan.';
    }

    public function addWebhook(): void
    {
        $this->validate([
            'webhookClient' => ['required', 'string', 'max:64'],
            'webhookUrl' => ['required', 'url', 'max:500'],
        ], [
            'webhookClient.required' => 'Unesi naziv klijenta.',
            'webhookUrl.url' => 'Unesi validan HTTP/HTTPS URL.',
        ]);

        SmsWebhook::query()->create([
            'client_app' => trim($this->webhookClient),
            'url' => trim($this->webhookUrl),
            'is_active' => true,
        ]);

        $this->reset('webhookClient', 'webhookUrl');
        $this->flashType = 'ok';
        $this->flashMessage = 'Webhook je dodat.';
    }

    public function toggleWebhook(int $id): void
    {
        $wh = SmsWebhook::query()->find($id);
        if ($wh) {
            $wh->update(['is_active' => ! $wh->is_active]);
        }
    }

    public function deleteWebhook(int $id): void
    {
        SmsWebhook::query()->whereKey($id)->delete();
        $this->flashType = 'ok';
        $this->flashMessage = 'Webhook je obrisan.';
    }

    public function render(): View
    {
        return view('livewire.tokens', [
            'tokens' => PersonalAccessToken::query()->latest('id')->get(),
            'webhooks' => SmsWebhook::query()->latest('id')->get(),
            'apiBase' => url('/api/v1'),
        ]);
    }
}
