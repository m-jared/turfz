@extends('shared.layout')
@section('content')
    <x-guest-layout>
        <div class="container py-5">
            <div class="row justify-content-center">
                <div class="text-center text-white mb-4">
                    <h2>Login</h2>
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

                            <!-- Login Form -->
                            <form method="POST" action="{{ route('login') }}">
                                @csrf

                                <!-- Email -->
                                <div class="form-floating mb-3">
                                    <input type="email" class="form-control rounded bg-dark text-light border-light"
                                        id="email" name="email" value="{{ old('email') }}" required autofocus
                                        autocomplete="username" placeholder="Email">
                                    <label for="email">{{ __('Email') }}</label>
                                </div>

                                <!-- Password -->
                                <div class="form-floating mb-3">
                                    <input type="password" class="form-control rounded bg-dark text-light border-light"
                                        id="password" name="password" required autocomplete="current-password"
                                        placeholder="Password">
                                    <label for="password">{{ __('Password') }}</label>
                                </div>



                                <!-- Forgot Password & Submit -->
                                <div class="d-flex justify-content-between align-items-center">
                                    @if (Route::has('password.request'))
                                        <a href="{{ route('password.request') }}"
                                            class="text-decoration-none text-info small">
                                            {{ __('Forgot your password?') }}
                                        </a>
                                        <a href="{{ route('register') }}" class="text-decoration-none text-info small">
                                            {{ __('Not yet registered?') }}
                                        </a>
                                    @endif

                                    <button type="submit" class="btn btn-sm rounded btn-main">
                                        {{ __('Log in') }}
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
