<div class="card bg-dark text-light shadow-sm mb-4">
    <div class="card-body">

        <h5 class="mb-3">{{ __('Browser Sessions') }}</h5>
        <p class="text-light small mb-4">
            {{ __('Manage and log out your active sessions on other browsers and devices.') }}
        </p>

        <div class="text-light small mb-3">
            {{ __('If necessary, you may log out of all of your other browser sessions across all of your devices. Some of your recent sessions are listed below; however, this list may not be exhaustive. If you feel your account has been compromised, you should also update your password.') }}
        </div>

        @if (count($this->sessions) > 0)
            <div class="mt-4">
                @foreach ($this->sessions as $session)
                    <div class="d-flex align-items-center mb-3">
                        <div>
                            @if ($session->agent->isDesktop())
                                <i class="bi bi-laptop text-secondary fs-4"></i>
                            @else
                                <i class="bi bi-phone text-secondary fs-4"></i>
                            @endif
                        </div>

                        <div class="ms-3">
                            <div class="text-sm text-light">
                                {{ $session->agent->platform() ?? __('Unknown') }} -
                                {{ $session->agent->browser() ?? __('Unknown') }}
                            </div>

                            <div class="text-xs text-secondary">
                                {{ $session->ip_address }},
                                @if ($session->is_current_device)
                                    <span class="text-success fw-semibold">{{ __('This device') }}</span>
                                @else
                                    {{ __('Last active') }} {{ $session->last_active }}
                                @endif
                            </div>
                        </div>
                    </div>
                @endforeach
            </div>
        @endif

        <div class="d-flex align-items-center mt-4">
            <x-button wire:click="confirmLogout" wire:loading.attr="disabled" class="btn btn-primary">
                {{ __('Log Out Other Browser Sessions') }}
            </x-button>

            <x-action-message class="ms-3 text-light" on="loggedOut">
                {{ __('Done.') }}
            </x-action-message>
        </div>

        <!-- Log Out Other Devices Confirmation Modal -->
        <x-dialog-modal wire:model.live="confirmingLogout">
            <x-slot name="title">
                {{ __('Log Out Other Browser Sessions') }}
            </x-slot>

            <x-slot name="content">
                <p class="text-light small">
                    {{ __('Please enter your password to confirm you would like to log out of your other browser sessions across all of your devices.') }}
                </p>

                <div class="mt-3" x-data="{}"
                    x-on:confirming-logout-other-browser-sessions.window="setTimeout(() => $refs.password.focus(), 250)">
                    <x-input type="password" class="form-control bg-dark text-light border-light w-75"
                        autocomplete="current-password" placeholder="{{ __('Password') }}" x-ref="password"
                        wire:model="password" wire:keydown.enter="logoutOtherBrowserSessions" />

                    <x-input-error for="password" class="mt-2 text-light" />
                </div>
            </x-slot>

            <x-slot name="footer">
                <x-secondary-button wire:click="$toggle('confirmingLogout')" wire:loading.attr="disabled"
                    class="btn btn-secondary">
                    {{ __('Cancel') }}
                </x-secondary-button>

                <x-button class="ms-2 btn btn-primary" wire:click="logoutOtherBrowserSessions"
                    wire:loading.attr="disabled">
                    {{ __('Log Out Other Browser Sessions') }}
                </x-button>
            </x-slot>
        </x-dialog-modal>

    </div>
</div>
