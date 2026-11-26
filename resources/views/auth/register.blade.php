@extends('shared.layout')
@section('content')
    <x-guest-layout>
        <div class="container py-5">
            <div class="row justify-content-center">
                <div class="text-center text-white mb-4">
                    <h2>Register</h2>
                </div>
                <div class="col-md-6 col-lg-5">
                    <div class="card shadow-sm border-0 bg-dark text-light">
                        <div class="card-body">
                            <!-- Logo -->


                            <!-- Validation Errors -->
                            @if ($errors->any())
                                <div class="alert alert-danger">
                                    <ul class="mb-0">
                                        @foreach ($errors->all() as $error)
                                            <li>{{ $error }}</li>
                                        @endforeach
                                    </ul>
                                </div>
                            @endif

                            <!-- Session Status -->
                            @if (session('status'))
                                <div class="alert alert-success">
                                    {{ session('status') }}
                                </div>
                            @endif

                            <!-- Registration Form -->
                            <form method="POST" action="{{ route('register') }}">
                                @csrf

                                <!-- Account type (FR-01) -->
                                @php($selectedRole = old('role', request('role', 'player')))
                                <div class="mb-3">
                                    <label class="form-label d-block">{{ __('I want to') }}</label>
                                    <div class="btn-group w-100" role="group" aria-label="Account type">
                                        <input type="radio" class="btn-check" name="role" id="role_player"
                                            value="player" autocomplete="off" @checked($selectedRole === 'player')>
                                        <label class="btn btn-outline-success" for="role_player">
                                            <i class="bi bi-person-running"></i> Book turfs (Player)
                                        </label>
                                        <input type="radio" class="btn-check" name="role" id="role_owner"
                                            value="owner" autocomplete="off" @checked($selectedRole === 'owner')>
                                        <label class="btn btn-outline-success" for="role_owner">
                                            <i class="bi bi-building"></i> List my turf (Owner)
                                        </label>
                                    </div>
                                </div>

                                <!-- Name -->
                                <div class="form-floating mb-3">
                                    <input type="text" class="form-control rounded bg-dark text-light border-light"
                                        id="name" name="name" value="{{ old('name') }}" required autofocus
                                        autocomplete="name" placeholder="Name">
                                    <label for="name">{{ __('Name') }}</label>
                                </div>
                                <div class="form-floating mb-3">
                                    <input type="tel" class="form-control rounded bg-dark text-light border-light"
                                        id="phone" name="phone" value="{{ old('phone') }}" required
                                        autocomplete="tel" placeholder="0712 345 678">
                                    <label for="phone">{{ __('Phone (e.g. 0712 345 678)') }}</label>
                                </div>

                                <!-- Preferred area (optional, DR-01) -->
                                <div class="form-floating mb-3">
                                    <select class="form-select rounded bg-dark text-light border-light"
                                        id="preferred_location" name="preferred_location">
                                        <option value="">Not set</option>
                                        @foreach (array_keys(config('turfz.areas')) as $area)
                                            <option value="{{ $area }}" @selected(old('preferred_location') === $area)>{{ $area }}</option>
                                        @endforeach
                                    </select>
                                    <label for="preferred_location">{{ __('Preferred area (optional)') }}</label>
                                </div>

                                <!-- Email -->
                                <div class="form-floating mb-3">
                                    <input type="email" class="form-control rounded bg-dark text-light border-light"
                                        id="email" name="email" value="{{ old('email') }}" required
                                        autocomplete="username" placeholder="Email">
                                    <label for="email">{{ __('Email') }}</label>
                                </div>

                                <!-- Password -->
                                <div class="form-floating mb-3">
                                    <input type="password" class="form-control rounded bg-dark text-light border-light"
                                        id="password" name="password" required autocomplete="new-password"
                                        placeholder="Password">
                                    <label for="password">{{ __('Password') }}</label>
                                </div>

                                <!-- Confirm Password -->
                                <div class="form-floating mb-3">
                                    <input type="password" rounded
                                        class="form-control rounded bg-dark text-light border-light"
                                        id="password_confirmation" name="password_confirmation" required
                                        autocomplete="new-password" placeholder="Confirm Password">
                                    <label for="password_confirmation">{{ __('Confirm Password') }}</label>
                                </div>

                                <!-- Terms & Privacy -->
                                @if (Laravel\Jetstream\Jetstream::hasTermsAndPrivacyPolicyFeature())
                                    <div class="form-check mb-3">
                                        <input class="form-check-input" type="checkbox" name="terms" id="terms"
                                            required @checked(old('terms'))>
                                        <label class="form-check-label small" for="terms">
                                            {!! __('I agree to the :terms_of_service and :privacy_policy', [
                                                'terms_of_service' =>
                                                    '<a target="_blank" href="' .
                                                    route('terms.show') .
                                                    '" class="text-info text-decoration-none">' .
                                                    __('Terms of Service') .
                                                    '</a>',
                                                'privacy_policy' =>
                                                    '<a target="_blank" href="' .
                                                    route('policy.show') .
                                                    '" class="text-info text-decoration-none">' .
                                                    __('Privacy Policy') .
                                                    '</a>',
                                            ]) !!}
                                        </label>
                                    </div>
                                @endif

                                <!-- Already Registered & Submit -->
                                <div class="d-flex justify-content-between align-items-center">
                                    <a href="{{ route('login') }}" class="text-decoration-none text-info small">
                                        {{ __('Already registered?') }}
                                    </a>
                                    <button type="submit" class="btn btn-sm rounded btn-main">
                                        {{ __('Register') }}
                                    </button>
                                </div>
                            </form>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </x-guest-layout>
@endsection
