@extends('shared.layout')
@section('no_navbar', true)
@section('no_footer', true)

@section('content')
    <div class="admin-container">

        @include('shared.owner-sidebar')

        <!-- Main Content -->
        <div class="admin-content">

            <h1 class="admin-title">Manage Your Turf(s)</h1>

            <div class="d-flex justify-content-between mb-3">
                <h3 style="color:#00c896;">Turf Listings</h3>
                <a href="{{ route('addArena') }}" class="btn btn-main">+ Add New Turf</a>
            </div>

            <div class="table-wrapper mt-0 table-responsive-turf">
                <table>
                    <thead>
                        <tr>
                            <th>Turf Name</th>
                            <th>Location</th>
                            <th>Price/Hr</th>
                            <th>Open slots</th>
                            <th>Bookings</th>
                            <th>Rating</th>
                            <th>Status</th>
                            <th>Actions</th>
                        </tr>
                    </thead>

                    <tbody>
                        @forelse ($arenas as $arena)
                            <tr>
                                <td>{{ $arena->name }}</td>
                                <td>{{ $arena->location }}
                                    @unless ($arena->hasCoordinates())
                                        <br><small class="text-warning">No map coordinates. Edit to add them.</small>
                                    @endunless
                                </td>
                                <td>KES {{ number_format($arena->price_per_hour) }}</td>
                                <td>{{ $arena->open_slots_count }}</td>
                                <td>{{ $arena->bookings_count }}</td>
                                <td>{{ $arena->reviews_avg_rating ? round($arena->reviews_avg_rating, 1) . ' ★' : '—' }}</td>
                                <td>
                                    <span class="{{ $arena->is_active ? 'text-success' : 'text-warning' }}">
                                        {{ $arena->is_active ? 'Listed' : 'Hidden' }}</span>
                                </td>
                                <td class="text-nowrap">
                                    <a href="{{ route('slots.index', $arena) }}" class="btn btn-sm btn-main">Slots</a>
                                    <a href="{{ route('showOneArena', $arena->id) }}" class="btn btn-sm btn-outline-light">View</a>
                                    <a href="{{ route('showEditArena', $arena->id) }}" class="btn btn-sm btn-warning text-dark">Edit</a>
                                    <form action="{{ route('arenas.toggle', $arena) }}" method="POST" style="display:inline;">
                                        @csrf
                                        <button type="submit" class="btn btn-sm btn-secondary">{{ $arena->is_active ? 'Hide' : 'Show' }}</button>
                                    </form>
                                    @if ($arena->bookings_count === 0)
                                        <form action="{{ route('deleteArena', $arena->id) }}" method="POST" style="display:inline;">
                                            @csrf
                                            <button type="submit" class="btn btn-sm btn-danger"
                                                onclick="return confirm('Delete {{ $arena->name }} permanently?')">Delete</button>
                                        </form>
                                    @endif
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="8" class="text-center p-4">
                                    No turfs yet. <a href="{{ route('addArena') }}" class="text-info">Add your first turf</a>.
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
            <small class="text-secondary d-block mt-2">Turfs with booking history can't be deleted, so the history is
                kept. Hide them instead.</small>
        </div>
    </div>
@endsection
