<div class="card bg-dark text-light shadow-sm mb-4">
    <div class="card-body">

        <h5 class="mb-3">{{ __('Delete Account') }}</h5>
        <p class="text-light small mb-4">
            {{ __('Permanently delete your account.') }}
        </p>

        <div class="text-light small mb-3">
            {{ __('Once your account is deleted, all of its resources and data will be permanently deleted. Before deleting your account, please download any data or information that you wish to retain.') }}
        </div>

        <div class="mb-3">
            <x-danger-button wire:click="confirmUserDeletion" wire:loading.attr="disabled" class="btn btn-danger">
                {{ __('Delete Account') }}
            </x-danger-button>
        </div>

        <!-- Delete User Confirmation Modal -->
        <x-dialog-modal wire:model.live="confirmingUserDeletion">
            <x-slot name="title">
                {{ __('Delete Account') }}
            </x-slot>

            <x-slot name="content">
                <p class="text-light small">
                    {{ __('Are you sure you want to delete your account? Once your account is deleted, all of its resources and data will be permanently deleted. Please enter your password to confirm you would like to permanently delete your account.') }}
                </p>

                <div class="mt-3" x-data="{}"
                    x-on:confirming-delete-user.window="setTimeout(() => $refs.password.focus(), 250)">
                    <x-input type="password" class="form-control bg-dark text-light border-light w-75"
                        autocomplete="current-password" placeholder="{{ __('Password') }}" x-ref="password"
                        wire:model="password" wire:keydown.enter="deleteUser" />

                    <x-input-error for="password" class="mt-2 text-light" />
                </div>
            </x-slot>

            <x-slot name="footer">
                <x-secondary-button wire:click="$toggle('confirmingUserDeletion')" wire:loading.attr="disabled"
                    class="btn btn-secondary">
                    {{ __('Cancel') }}
                </x-secondary-button>

                <x-danger-button class="ms-2 btn btn-danger" wire:click="deleteUser" wire:loading.attr="disabled">
                    {{ __('Delete Account') }}
                </x-danger-button>
            </x-slot>
        </x-dialog-modal>

    </div>
</div>
