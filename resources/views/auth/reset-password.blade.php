@extends('shared.layout')

@section('content')
    <x-guest-layout>
        <div class="container py-5">
            <div class="row justify-content-center">
                <div class="col-md-6 col-lg-5">
                    <div class="card shadow-sm border-0 bg-dark text-light">
                        <div class="card-body">

                            {{-- Logo --}}
                            @isset($logo)
                                <div class="text-center mb-3">
                                    {{ $logo }}
                                </div>
                            @endisset

                            {{-- Validation Errors --}}
                            @if ($errors->any())
                                <div class="alert alert-danger">
                                    <ul class="mb-0">
                                        @foreach ($errors->all() as $error)
                                            <li>{{ $error }}</li>
                                        @endforeach
                                    </ul>
                                </div>
                            @endif

                            {{-- Session Status --}}
                            @if (session('status'))
                                <div class="alert alert-success">
                                    {{ session('status') }}
                                </div>
                            @endif

                            {{-- Password Reset Form --}}
                            <form method="POST" action="{{ route('password.update') }}">
                                @csrf
                                <input type="hidden" name="token" value="{{ $request->route('token') }}">

                                {{-- Email --}}
                                <div class="form-floating mb-3">
                                    <input type="email" class="form-control bg-dark text-light border-light"
                                        id="email" name="email" placeholder="Email"
                                        value="{{ old('email', $request->email) }}" required autofocus
                                        autocomplete="username">
                                    <label for="email">{{ __('Email') }}</label>
                                </div>

                                {{-- New Password --}}
                                <div class="form-floating mb-3">
                                    <input type="password" class="form-control bg-dark text-light border-light"
                                        id="password" name="password" placeholder="New Password" required
                                        autocomplete="new-password">
                                    <label for="password">{{ __('New Password') }}</label>
                                </div>

                                {{-- Confirm Password --}}
                                <div class="form-floating mb-4">
                                    <input type="password" class="form-control bg-dark text-light border-light"
                                        id="password_confirmation" name="password_confirmation"
                                        placeholder="Confirm Password" required autocomplete="new-password">
                                    <label for="password_confirmation">{{ __('Confirm Password') }}</label>
                                </div>

                                <div class="d-flex justify-content-between align-items-center">
                                    <a href="{{ route('login') }}" class="text-decoration-none text-info small">
                                        {{ __('Back to login') }}
                                    </a>

                                    <button type="submit" class="btn btn-primary">
                                        {{ __('Reset Password') }}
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
