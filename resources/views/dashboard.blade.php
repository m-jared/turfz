@extends('shared.layout')
@section('content')
    <!-- 🏟️ Hero Section -->
    <section class="hero">
        <div class="container">
            <h1>Welcome back, {{ \Illuminate\Support\Str::of(Auth::user()->name)->before(' ') }}</h1>
            @if (Auth::user()->isOwner())
                <p class="mt-3">Manage your turfs, slots and bookings from the owner panel.</p>
                <a href="{{ route('showAdmin') }}" class="btn btn-main mt-3">Open Owner Panel</a>
            @else
                <p class="mt-3">Find a turf and book your next game.</p>
                <div class="mt-4 mx-auto" style="max-width: 1000px;">
                    @include('shared.search-bar')
                </div>
            @endif
        </div>
    </section>

    @if ($nextBooking)
        <section class="pt-5">
            <div class="container">
                <div class="stat-card d-flex flex-wrap justify-content-between align-items-center gap-3">
                    <div>
                        <h4 class="mb-1">Your next game</h4>
                        <div class="stat-value" style="font-size: 1.4rem;">{{ $nextBooking->arena->name }}</div>
                        <div>{{ \Carbon\Carbon::parse($nextBooking->date)->format('l, d M') }} ·
                            {{ $nextBooking->timeLabel() }} · Ref {{ $nextBooking->reference }}</div>
                    </div>
                    <a href="{{ route('viewUserBookings') }}" class="btn btn-main">My Bookings</a>
                </div>
            </div>
        </section>
    @endif

    {{-- FR-12: personalised recommendations --}}
    @if ($recommended->isNotEmpty())
        <section class="py-5">
            <div class="container">
                <h2 class="section-title mb-2">Recommended for you</h2>
                <p class="text-secondary mb-4 small">
                    @if ($recommended->first()->recommendation_source === 'collaborative')
                        Based on turfs that players with similar bookings enjoyed.
                    @else
                        Popular turfs{{ Auth::user()->preferred_location ? ' near ' . Auth::user()->preferred_location : '' }}.
                        Suggestions get more personal after a few bookings.
                    @endif
                </p>
                <div class="row g-4">
                    @foreach ($recommended as $arena)
                        <div class="col-md-6 col-lg-4">
                            @include('shared.arena-card', [
                                'arena' => $arena,
                                'badge' => $arena->recommendation_source === 'collaborative' ? 'For you' : 'Popular',
                            ])
                        </div>
                    @endforeach
                </div>
            </div>
        </section>
    @endif

    <!-- ⚽ Featured Arenas -->
    <section class="py-5">
        <div class="container">
            <h2 class="section-title text-center mb-5">Featured Arenas</h2>

            <div class="row g-4">
                @forelse ($arenas as $arena)
                    <div class="col-md-4">@include('shared.arena-card', ['arena' => $arena])</div>
                @empty
                    <p class="text-center">No arenas added yet.</p>
                @endforelse
            </div>

            <div class="text-center">
                <a href="{{ route('showArenas') }}" class="btn btn-main mt-4">View all arenas</a>
            </div>
        </div>
    </section>
@endsection
