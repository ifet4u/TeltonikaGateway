<div>
    <div class="page-head">
        <div>
            <h1>{{ __('My account') }}</h1>
            <p>{{ __('Update profile details and password for the admin panel.') }}</p>
        </div>
    </div>

    <div class="grid-even">
        <div class="card">
            <h2>{{ __('Profile details') }}</h2>

            @if ($profileFlash)
                <div class="alert alert-ok">{{ $profileFlash }}</div>
            @endif

            <form wire:submit="updateProfile">
                <div style="margin-bottom:14px;">
                    <label for="profile-name">{{ __('Name') }}</label>
                    <input id="profile-name" type="text" wire:model="name" autocomplete="name" required>
                    @error('name') <div class="field-error">{{ $message }}</div> @enderror
                </div>

                <div style="margin-bottom:16px;">
                    <label for="profile-email">{{ __('Email address (login)') }}</label>
                    <input id="profile-email" type="email" wire:model="email" autocomplete="email" required>
                    @error('email') <div class="field-error">{{ $message }}</div> @enderror
                </div>

                <button type="submit" class="btn btn-primary" wire:loading.attr="disabled">{{ __('Save details') }}</button>
            </form>
        </div>

        <div class="card">
            <h2>{{ __('Change password') }}</h2>

            @if ($passwordFlash)
                <div class="alert alert-ok">{{ $passwordFlash }}</div>
            @endif

            <form wire:submit="updatePassword">
                <div style="margin-bottom:14px;">
                    <label for="pw-current">{{ __('Current password') }}</label>
                    <input id="pw-current" type="password" wire:model="currentPassword" autocomplete="current-password" required>
                    @error('currentPassword') <div class="field-error">{{ $message }}</div> @enderror
                </div>

                <div style="margin-bottom:14px;">
                    <label for="pw-new">{{ __('New password (min. 8 chars, letters & numbers)') }}</label>
                    <input id="pw-new" type="password" wire:model="newPassword" autocomplete="new-password" required>
                    @error('newPassword') <div class="field-error">{{ $message }}</div> @enderror
                </div>

                <div style="margin-bottom:16px;">
                    <label for="pw-confirm">{{ __('Confirm new password') }}</label>
                    <input id="pw-confirm" type="password" wire:model="newPasswordConfirmation" autocomplete="new-password" required>
                    @error('newPasswordConfirmation') <div class="field-error">{{ $message }}</div> @enderror
                </div>

                <button type="submit" class="btn btn-primary" wire:loading.attr="disabled">{{ __('Change password') }}</button>
            </form>
        </div>
    </div>

    <div class="card">
        <h2>{{ __('Security note') }}</h2>
        <div class="muted small">
            {{ __('Changing your password updates admin panel access only and does not affect Sanctum API tokens. Seeding on Docker restart will not overwrite an existing user.') }}
        </div>
    </div>
</div>
