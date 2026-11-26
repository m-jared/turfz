@extends('shared.layout')

@section('content')
    <x-guest-layout>
        <div class="container py-5">
            <div class="row justify-content-center">
                <div class="text-center text-white mb-4">
                    <h2>Reset Password</h2>
                </div>
                <div class="col-md-6 col-lg-5">
                    <div class="card shadow-sm border-0 bg-dark text-light">
                        <div class="card-body">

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
                            <form method="POST" action="{{ route('password.email') }}">
                                @csrf

                                {{-- Email --}}
                                <div class="form-floating mb-3">
                                    <input type="email" class="form-control bg-dark text-light border-light"
                                        id="email" name="email" value="{{ old('email') }}" required autofocus
                                        placeholder="Email">
                                    <label for="email">{{ __('Email') }}</label>
                                </div>

                                {{-- Submit --}}
                                <div class="d-flex justify-content-between align-items-center">
                                    <a href="{{ route('login') }}" class="text-decoration-none text-info small">
                                        {{ __('Back to login?') }}
                                    </a>
                                    <button type="submit" class="btn btn-primary">
                                        {{ __('Send Reset Link') }}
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
