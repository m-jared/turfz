<div class="card bg-dark text-light shadow-sm mb-4">
    <div class="card-body">

        <h5 class="mb-3">{{ __('Update Password') }}</h5>
        <p class="text-light small mb-4">
            {{ __('Ensure your account is using a long, random password to stay secure.') }}
        </p>

        <form wire:submit.prevent="updatePassword">

            <!-- Current Password -->
            <div class="mb-3">
                <label for="current_password" class="form-label">{{ __('Current Password') }}</label>
                <input id="current_password" type="password" class="form-control bg-dark text-light border-light"
                    wire:model="state.current_password" autocomplete="current-password">
                <x-input-error for="current_password" class="mt-2 text-light" />
            </div>

            <!-- New Password -->
            <div class="mb-3">
                <label for="password" class="form-label">{{ __('New Password') }}</label>
                <input id="password" type="password" class="form-control bg-dark text-light border-light"
                    wire:model="state.password" autocomplete="new-password">
                <x-input-error for="password" class="mt-2 text-light" />
            </div>

            <!-- Confirm Password -->
            <div class="mb-3">
                <label for="password_confirmation" class="form-label">{{ __('Confirm Password') }}</label>
                <input id="password_confirmation" type="password" class="form-control bg-dark text-light border-light"
                    wire:model="state.password_confirmation" autocomplete="new-password">
                <x-input-error for="password_confirmation" class="mt-2 text-light" />
            </div>

            <div class="d-flex align-items-center gap-2">
                <x-action-message class="text-success me-3" on="saved">
                    {{ __('Saved.') }}
                </x-action-message>

                <button type="submit" class="btn btn-primary">
                    {{ __('Save') }}
                </button>
            </div>

        </form>
    </div>
</div>
