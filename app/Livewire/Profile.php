<?php

namespace App\Livewire;

use App\Models\User;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Password;
use Illuminate\View\View;
use Livewire\Attributes\Title;
use Livewire\Component;

#[Title('Moj nalog')]
class Profile extends Component
{
    // Osnovni podaci
    public string $name = '';
    public string $email = '';

    // Promena lozinke
    public string $currentPassword = '';
    public string $newPassword = '';
    public string $newPasswordConfirmation = '';

    public ?string $profileFlash = null;
    public ?string $passwordFlash = null;

    public function mount(): void
    {
        /** @var User $user */
        $user = Auth::user();
        $this->name = (string) $user->name;
        $this->email = (string) $user->email;
    }

    public function updateProfile(): void
    {
        /** @var User $user */
        $user = Auth::user();

        $validated = $this->validate([
            'name' => ['required', 'string', 'max:100'],
            'email' => [
                'required',
                'email',
                'max:150',
                Rule::unique('users', 'email')->ignore($user->id),
            ],
        ], [
            'name.required' => 'Unesi ime.',
            'email.required' => 'Unesi email adresu.',
            'email.email' => 'Unesi validnu email adresu.',
            'email.unique' => 'Ta email adresa je već zauzeta.',
        ]);

        $user->update([
            'name' => trim($validated['name']),
            'email' => trim($validated['email']),
        ]);

        $this->profileFlash = __('Profile saved.');
    }

    public function updatePassword(): void
    {
        /** @var User $user */
        $user = Auth::user();

        $this->validate([
            'currentPassword' => ['required', 'current_password'],
            'newPassword' => [
                'required',
                'string',
                Password::min(8)->letters()->numbers(),
                'different:currentPassword',
            ],
            'newPasswordConfirmation' => ['required', 'same:newPassword'],
        ], [
            'currentPassword.required' => 'Unesi trenutnu lozinku.',
            'currentPassword.current_password' => 'Trenutna lozinka nije tačna.',
            'newPassword.required' => 'Unesi novu lozinku.',
            'newPassword.different' => 'Nova lozinka mora biti različita od trenutne.',
            'newPasswordConfirmation.required' => 'Potvrdi novu lozinku.',
            'newPasswordConfirmation.same' => 'Potvrda lozinke se ne poklapa.',
        ]);

        $user->forceFill([
            'password' => Hash::make($this->newPassword),
            'remember_token' => Str::random(60),
        ])->save();

        // Osveži trenutnu sesiju (ostaješ ulogovan)
        session()->regenerate();

        $this->reset('currentPassword', 'newPassword', 'newPasswordConfirmation');
        $this->passwordFlash = __('Password updated.');
    }

    public function render(): View
    {
        return view('livewire.profile');
    }
}
