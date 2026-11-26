@extends('shared.layout')
@section('content')
    <div class="container py-5">
        <div class="row justify-content-center">
            <div class="col-lg-8">

                <h2 class="text-white mb-4 text-center">{{ __('Profile') }}</h2>

                {{-- Update Profile Information --}}
                @if (Laravel\Fortify\Features::canUpdateProfileInformation())
                    <div class="card bg-dark text-light shadow-sm mb-4">
                        <div class="card-body">
                            @livewire('profile.update-profile-information-form')
                        </div>
                    </div>
                @endif

                {{-- Update Password --}}
                @if (Laravel\Fortify\Features::enabled(Laravel\Fortify\Features::updatePasswords()))
                    <div class="card bg-dark text-light shadow-sm mb-4">
                        <div class="card-body">
                            @livewire('profile.update-password-form')
                        </div>
                    </div>
                @endif

                {{-- Two-Factor Authentication --}}
                @if (Laravel\Fortify\Features::canManageTwoFactorAuthentication())
                    <div class="card bg-dark text-light shadow-sm mb-4">
                        <div class="card-body">
                            @livewire('profile.two-factor-authentication-form')
                        </div>
                    </div>
                @endif

                {{-- Logout Other Browser Sessions --}}
                <div class="card bg-dark text-light shadow-sm mb-4">
                    <div class="card-body">
                        @livewire('profile.logout-other-browser-sessions-form')
                    </div>
                </div>

                {{-- Account Deletion --}}
                @if (Laravel\Jetstream\Jetstream::hasAccountDeletionFeatures())
                    <div class="card bg-dark text-light shadow-sm mb-4">
                        <div class="card-body">
                            @livewire('profile.delete-user-form')
                        </div>
                    </div>
                @endif

            </div>
        </div>
    </div>
@endsection
