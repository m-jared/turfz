@extends('shared.layout')

@section('content')
    <x-guest-layout>
        <div class="container py-5">
            <div class="row justify-content-center">
                <div class="col-md-6 col-lg-5">
                    <div class="card shadow-sm border-0 bg-dark text-light">
                        <div class="card-body">

                            <h5 class="mb-4 text-center">
                                This is a secure area of the application. Please confirm your password before continuing.
                            </h5>

                            {{-- Validation errors --}}
                            @if ($errors->any())
                                <div class="alert alert-danger">
                                    <ul class="mb-0">
                                        @foreach ($errors->all() as $error)
                                            <li>{{ $error }}</li>
                                        @endforeach
                                    </ul>
                                </div>
                            @endif

                            <form method="POST" action="{{ route('password.confirm') }}">
                                @csrf

                                {{-- Password --}}
                                <div class="form-floating mb-3">
                                    <input type="password" name="password"
                                        class="form-control bg-dark text-light border-light" id="password"
                                        placeholder="Password" required autofocus>
                                    <label for="password">Password</label>
                                </div>

                                <div class="d-flex justify-content-end">
                                    <button type="submit" class="btn btn-primary">
                                        Confirm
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
