@extends('shared.layout')
@section('content')
    <!-- 🏟️ Hero Section -->
    <section class="hero">
        <div class="container">
            <h1>Find and Book the Perfect Arena</h1>
            <p class="mt-3">Turfz connects turf owners with players across Nairobi. See live availability and book a
                slot in seconds.</p>
            <div class="mt-4 mx-auto" style="max-width: 1000px;">
                @include('shared.search-bar')
            </div>
        </div>
    </section>

    <!-- How it works -->
    <section class="py-5">
        <div class="container">
            <h2 class="section-title text-center mb-5">How it works</h2>
            <div class="row g-4 text-center">
                <div class="col-md-4">
                    <div class="stat-card h-100">
                        <i class="bi bi-search fs-1 text-turf"></i>
                        <h4 class="mt-3 text-white">Search</h4>
                        <p class="mb-0">Filter by area, date, time and budget. The closest turfs come first.</p>
                    </div>
                </div>
                <div class="col-md-4">
                    <div class="stat-card h-100">
                        <i class="bi bi-calendar2-check fs-1 text-turf"></i>
                        <h4 class="mt-3 text-white">Pick a slot</h4>
                        <p class="mb-0">See which slots are free right now. Taken slots are clearly marked.</p>
                    </div>
                </div>
                <div class="col-md-4">
                    <div class="stat-card h-100">
                        <i class="bi bi-lightning-charge fs-1 text-turf"></i>
                        <h4 class="mt-3 text-white">Play</h4>
                        <p class="mb-0">Your booking is confirmed instantly and emailed to you and the owner.</p>
                    </div>
                </div>
            </div>
        </div>
    </section>

    <!-- ⚽ Featured Arenas -->
    @if ($arenas->isNotEmpty())
        <section class="pb-5">
            <div class="container">
                <h2 class="section-title text-center mb-5">Featured Arenas</h2>
                <div class="row g-4">
                    @foreach ($arenas as $arena)
                        <div class="col-md-4">@include('shared.arena-card', ['arena' => $arena])</div>
                    @endforeach
                </div>
                <div class="text-center">
                    <a href="{{ route('showArenas') }}" class="btn btn-main mt-4">View all arenas</a>
                </div>
            </div>
        </section>
    @endif

    <!-- Owners -->
    <section class="pb-5">
        <div class="container">
            <div class="stat-card text-center p-5">
                <h3 class="text-white">Own a turf?</h3>
                <p>List it on Turfz, manage your slots online and see when demand peaks.</p>
                <a href="{{ route('register', ['role' => 'owner']) }}" class="btn btn-main">Become a Host</a>
            </div>
        </div>
    </section>
@endsection
