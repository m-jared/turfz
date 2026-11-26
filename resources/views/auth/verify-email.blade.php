@extends('shared.layout')
@section('content')
    <x-guest-layout>
        <div class="container py-5">
            <div class="row justify-content-center">
                <div class="col-md-6 col-lg-5">
                    <div class="card shadow-sm border-0 bg-dark text-light">
                        <div class="card-body">
                            <!-- Logo -->


                            <!-- Instructions -->
                            <div class="mb-4 text-light small">
                                {{ __('Before continuing, could you verify your email address by clicking on the link we just emailed to you? If you didn\'t receive the email, we will gladly send you another.') }}
                            </div>

                            <!-- Status Message -->
                            @if (session('status') == 'verification-link-sent')
                                <div class="alert alert-success">
                                    {{ __('A new verification link has been sent to the email address you provided in your profile settings.') }}
                                </div>
                            @endif

                            <!-- Actions -->
                            <div class="d-flex flex-column flex-md-row justify-content-between align-items-center mt-4">
                                <!-- Resend Verification Email -->
                                <form method="POST" action="{{ route('verification.send') }}" class="mb-3 mb-md-0">
                                    @csrf
                                    <button type="submit" class="btn btn-primary w-100">
                                        {{ __('Resend Verification Email') }}
                                    </button>
                                </form>

                                <div class="d-flex align-items-center gap-2">
                                    <!-- Edit Profile -->
                                    <a href="{{ route('profile.show') }}" class="btn btn-outline-info btn-sm">
                                        {{ __('Edit Profile') }}
                                    </a>

                                    <!-- Log Out -->
                                    <form method="POST" action="{{ route('logout') }}">
                                        @csrf
                                        <button type="submit" class="btn btn-outline-warning btn-sm">
                                            {{ __('Log Out') }}
                                        </button>
                                    </form>
                                </div>
                            </div>

                        </div>
                    </div>
                </div>
            </div>
        </div>
    </x-guest-layout>
@endsection
