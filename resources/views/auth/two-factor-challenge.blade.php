@extends('shared.layout')

@section('content')
    <x-guest-layout>
        <div class="container py-5 d-flex justify-content-center" style="min-height: 90vh;">
            <div class="col-md-6 col-lg-5">
                <div class="card shadow-sm border-0 bg-dark text-light mt-5">
                    <div class="card-body">

                        {{-- Header --}}
                        <h4 class="mb-3 text-center">Two-Factor Authentication</h4>

                        {{-- Info Text --}}
                        <p id="auth-text" class="text-light">
                            Please confirm access to your account by entering the authentication code from your
                            Authenticator App.
                        </p>

                        <p id="recovery-text" class="text-light d-none">
                            Please confirm access to your account by entering one of your emergency recovery codes.
                        </p>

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

                        {{-- Two-Factor Form --}}
                        <form method="POST" action="{{ route('two-factor.login') }}">
                            @csrf

                            {{-- Authenticator Code Field --}}
                            <div id="auth-field" class="form-floating mb-3">
                                <input type="text" class="form-control bg-dark text-light border-light" id="code"
                                    name="code" placeholder="Authentication Code" inputmode="numeric"
                                    autocomplete="one-time-code">
                                <label for="code">Authentication Code</label>
                            </div>

                            {{-- Recovery Code Field --}}
                            <div id="recovery-field" class="form-floating mb-3 d-none">
                                <input type="text" class="form-control bg-dark text-light border-light"
                                    id="recovery_code" name="recovery_code" placeholder="Recovery Code"
                                    autocomplete="one-time-code">
                                <label for="recovery_code">Recovery Code</label>
                            </div>

                            <div class="d-flex justify-content-between align-items-center mt-3">
                                <button type="button" id="showRecovery" class="btn btn-link text-info p-0">
                                    Use a recovery code
                                </button>

                                <button type="button" id="showAuth" class="btn btn-link text-info p-0 d-none">
                                    Use an authentication code
                                </button>

                                <button type="submit" class="btn btn-primary">
                                    Log in
                                </button>
                            </div>
                        </form>

                    </div>
                </div>
            </div>
        </div>

        {{-- Toggle Script --}}
        <script>
            document.addEventListener("DOMContentLoaded", () => {
                const authField = document.getElementById("auth-field");
                const recoveryField = document.getElementById("recovery-field");
                const authText = document.getElementById("auth-text");
                const recoveryText = document.getElementById("recovery-text");
                const showRecovery = document.getElementById("showRecovery");
                const showAuth = document.getElementById("showAuth");
                const codeInput = document.getElementById("code");
                const recoveryInput = document.getElementById("recovery_code");

                showRecovery.addEventListener("click", () => {
                    authField.classList.add("d-none");
                    authText.classList.add("d-none");
                    showRecovery.classList.add("d-none");
                    recoveryField.classList.remove("d-none");
                    recoveryText.classList.remove("d-none");
                    showAuth.classList.remove("d-none");
                    recoveryInput.focus();
                });

                showAuth.addEventListener("click", () => {
                    recoveryField.classList.add("d-none");
                    recoveryText.classList.add("d-none");
                    showAuth.classList.add("d-none");
                    authField.classList.remove("d-none");
                    authText.classList.remove("d-none");
                    showRecovery.classList.remove("d-none");
                    codeInput.focus();
                });
            });
        </script>
    </x-guest-layout>
@endsection
