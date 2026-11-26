@extends('shared.layout')
@section('no_footer', true)
@section('no_navbar', true)

@push('styles')
<style>

    /* === USER DASHBOARD WRAPPER === */
    .user-container {
        display: flex;
        min-height: 100vh;
        background: #0f1722;
        color: #fff;
    }

    /* === SIDEBAR === */
    .user-sidebar {
        width: 240px;
        background: #121826;
        padding: 20px;
    }

    .user-sidebar h3 {
        color: #00c896;
        margin-bottom: 25px;
    }

    .user-sidebar a {
        display: block;
        padding: 10px 12px;
        margin-bottom: 5px;
        border-radius: 6px;
        text-decoration: none;
        color: #cbd5f5;
        transition: .2s;
    }

    .user-sidebar a:hover,
    .user-sidebar .active {
        background: #00c896;
        color: #000;
    }

    /* === MAIN CONTENT === */
    .user-content {
        flex: 1;
        padding: 30px;
    }

    .user-title {
        font-size: 28px;
        margin-bottom: 25px;
    }

    /* === STATS === */
    .user-stats {
        display: grid;
        grid-template-columns: repeat(auto-fit, minmax(220px, 1fr));
        gap: 16px;
        margin-bottom: 30px;
    }

    .user-stat-card {
        background: #121826;
        border-radius: 12px;
        padding: 18px;
        box-shadow: 0 0 8px rgba(0, 0, 0, .3);
    }

    .user-stat-card h4 {
        font-size: 14px;
        opacity: .7;
    }

    .user-stat-value {
        font-size: 26px;
        color: #00c896;
        margin-top: 6px;
    }

    /* === FILTER BAR === */
    .filter-bar {
        display: flex;
        gap: 10px;
        flex-wrap: wrap;
        margin-bottom: 15px;
    }

    .filter-bar select,
    .filter-bar input {
        padding: 8px 10px;
        border-radius: 7px;
        border: none;
        background: #1a2133;
        color: white;
    }

    /* === TABLE === */
    .user-table-wrapper {
        background: #121826;
        border-radius: 14px;
        padding: 15px;
        box-shadow: 0 0 10px rgba(0, 0, 0, .3);
    }

    table {
        width: 100%;
        border-collapse: collapse;
        color: #fff;
    }

    th,
    td {
        padding: 12px;
        font-size: 14px;
        border-bottom: 1px solid #222;
    }

    th {
        text-align: left;
        color: #00c896;
    }

    /* === STATUS TAGS === */
    .status-pill {
        padding: 5px 12px;
        border-radius: 20px;
        font-size: 12px;
        font-weight: 600;
    }

    .upcoming {
        background: #00c896;
        color: #000;
    }

    .past {
        background: #555;
        color: white;
    }

    /* === ACTION BUTTONS === */
    .btn-action {
        padding: 4px 10px;
        border-radius: 6px;
        text-decoration: none;
        color: #fff;
        font-size: 12px;
        margin-right: 4px;
    }

    .btn-edit {
        background: #3498db;
    }

    .btn-cancel {
        background: #dc3545;
    }

    .confirmed {
        background: #00c896;
        color: #000;
    }

    .completed {
        background: #3b82f6;
        color: #fff;
    }

    .cancelled {
        background: #dc3545;
        color: #fff;
    }

    .user-sidebar form button {
        display: block;
        width: 100%;
        text-align: left;
        padding: 10px 12px;
        border-radius: 6px;
        background: none;
        border: none;
        color: #dc3545;
    }

    @media (max-width: 767.98px) {
        .user-container { flex-direction: column; }
        .user-sidebar { width: 100%; display: flex; flex-wrap: wrap; gap: 6px; align-items: center; }
        .user-sidebar h3 { margin: 0 12px 0 0; }
        .user-sidebar a, .user-sidebar form button { width: auto; margin: 0; }
        .user-content { padding: 16px; }
    }
</style>
@endpush

@section('content')
    <div class="user-container">

        <!-- Sidebar -->
        <div class="user-sidebar">
            <h3>Turfz</h3>

            <a href="{{ route('dashboard') }}">Home</a>
            <a href="{{ route('showArenas') }}">Find a Turf</a>
            <a href="{{ route('viewUserBookings') }}" class="active">My Bookings</a>
            <a href="{{ route('profile.show') }}">Profile</a>
            <form action="{{ route('logout') }}" method="POST">
                @csrf
                <button type="submit" onclick="return confirm('Are you sure you want to log out?');">Logout</button>
            </form>
        </div>

        <!-- Main -->
        <div class="user-content">

            <h1 class="user-title">My Bookings</h1>

            <!-- Stats -->
            <div class="user-stats">
                <div class="user-stat-card">
                    <h4>Total Bookings</h4>
                    <div class="user-stat-value">{{ $stats['total'] }}</div>
                </div>
                <div class="user-stat-card">
                    <h4>Upcoming</h4>
                    <div class="user-stat-value">{{ $stats['upcoming'] }}</div>
                </div>
                <div class="user-stat-card">
                    <h4>Games Played</h4>
                    <div class="user-stat-value">{{ $stats['played'] }}</div>
                </div>
                <div class="user-stat-card">
                    <h4>Cancelled</h4>
                    <div class="user-stat-value">{{ $stats['cancelled'] }}</div>
                </div>
            </div>

            <!-- Filters -->
            <div class="filter-bar">
                <form action="{{ route('viewUserBookings') }}" method="GET" class="d-flex flex-wrap gap-2">
                    <select name="approvalFilter" id="approvalFilter" aria-label="Status">
                        @foreach (['all' => 'All', 'upcoming' => 'Upcoming', 'confirmed' => 'Confirmed', 'completed' => 'Completed', 'cancelled' => 'Cancelled'] as $value => $label)
                            <option value="{{ $value }}" @selected($filter === $value)>{{ $label }}</option>
                        @endforeach
                    </select>
                    <select name="sortSelect" id="sortSelect" aria-label="Sort">
                        <option value="date_desc" @selected($sort === 'date_desc')>Date (Newest)</option>
                        <option value="date_asc" @selected($sort === 'date_asc')>Date (Oldest)</option>
                    </select>
                    <button type="submit" class="btn btn-main p-2 px-3">Apply Filters</button>
                </form>
            </div>

            <!-- Table -->
            <div class="user-table-wrapper table-responsive-turf">
                <table id="bookingsTable">
                    <thead>
                        <tr>
                            <th class="text-black">Ref</th>
                            <th class="text-black">Arena</th>
                            <th class="text-black">Date</th>
                            <th class="text-black">Time</th>
                            <th class="text-black">Amount</th>
                            <th class="text-black">Status</th>
                            <th class="text-black" width="160">Actions</th>
                        </tr>
                    </thead>

                    <tbody>
                        @forelse($bookings as $booking)
                            @php
                                $played = $booking->hasBeenPlayed();
                                $label = $booking->status === 'cancelled' ? 'Cancelled' : ($played ? 'Completed' : 'Upcoming');
                                $pill = $booking->status === 'cancelled' ? 'cancelled' : ($played ? 'completed' : 'confirmed');
                            @endphp
                            <tr>
                                <td><a class="text-info" href="{{ route('bookings.show', $booking) }}">{{ $booking->reference }}</a></td>
                                <td>
                                    @if ($booking->arena)
                                        <a class="text-light" href="{{ route('showOneArena', $booking->arena_id) }}">{{ $booking->arena->name }}</a>
                                    @else
                                        Removed Arena
                                    @endif
                                </td>
                                <td>{{ \Carbon\Carbon::parse($booking->date)->format('D, M d, Y') }}</td>
                                <td>{{ $booking->timeLabel() }}</td>
                                <td>KES {{ number_format($booking->amount) }}</td>
                                <td><span class="status-pill {{ $pill }}">{{ $label }}</span></td>
                                <td>
                                    @if ($booking->canBeCancelled())
                                        <form action="{{ route('userCancelBooking', $booking) }}" method="POST" class="d-inline">
                                            @csrf
                                            <button class="btn btn-sm btn-danger btn-cancel"
                                                onclick="return confirm('Cancel this booking? The slot will be released.')">
                                                Cancel
                                            </button>
                                        </form>
                                    @elseif ($booking->isActive() && $booking->startsAt()->isFuture())
                                        <small class="text-secondary">Too close to kick-off to cancel</small>
                                    @elseif ($played && $booking->arena)
                                        <a href="{{ route('showOneArena', $booking->arena_id) }}" class="btn btn-sm btn-edit btn-action">Book again / Review</a>
                                    @else
                                        —
                                    @endif
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="7" class="text-light text-center py-4">
                                    No bookings found. <a href="{{ route('showArenas') }}" class="text-info">Find a turf</a>
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </div>
@endsection
