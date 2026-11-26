@extends('shared.layout')
@section('no_navbar', true)
@section('no_footer', true)

@section('content')
    <div class="admin-container">

        @include('shared.owner-sidebar')

        <div class="admin-content">

            <h1 class="admin-title">Settings</h1>

            <div class="stat-card">
                <h4>Owner Profile</h4>
                <p class="mb-1">Name: {{ $user->name }}</p>
                <p class="mb-1">Email: {{ $user->email }}</p>
                <p>Phone: {{ $user->phone }}</p>
                <a href="{{ route('profile.show') }}" class="btn btn-main">Edit Profile</a>
            </div>

            <div class="stat-card mt-4">
                <h4>Booking rules</h4>
                <p class="mb-1">Bookings are confirmed instantly. One booking per slot is enforced by the database.</p>
                <p class="mb-1">Players can cancel up to {{ config('turfz.cancellation_cutoff_hours') }} hours before kick-off.
                    You can cancel any upcoming booking from the Bookings page.</p>
                <p class="mb-0">Confirmation and cancellation emails go to you and the player.</p>
            </div>

            <div class="stat-card mt-4">
                <h4>Scheduling assistant</h4>
                <p>Forecasts are updated every night from your booking history. Suggestions only appear on your
                    dashboard and change nothing until you accept them.</p>
                <form method="POST" action="{{ route('forecast.refresh') }}">
                    @csrf
                    <button class="btn btn-main">Update forecast now</button>
                </form>
            </div>

            <div class="stat-card mt-4">
                <h4>Your turfs</h4>
                @forelse ($arenas as $arena)
                    <p class="mb-1">{{ $arena->name }} · <span class="{{ $arena->is_active ? 'text-success' : 'text-warning' }}">{{ $arena->is_active ? 'Listed' : 'Hidden' }}</span>
                        · <a href="{{ route('slots.index', $arena) }}" class="text-info">Manage slots</a></p>
                @empty
                    <p class="mb-0">No turfs yet. <a href="{{ route('addArena') }}" class="text-info">Add one</a>.</p>
                @endforelse
            </div>
        </div>
    </div>
@endsection
