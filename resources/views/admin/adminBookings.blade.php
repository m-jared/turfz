@extends('shared.layout')
@section('no_navbar', true)
@section('no_footer', true)

@section('content')
    <div class="admin-container">

        @include('shared.owner-sidebar')

        <div class="admin-content">

            <h1 class="admin-title">Bookings</h1>

            <form method="GET" class="d-flex flex-wrap gap-2 mb-3">
                <select name="status" class="form-select form-select-sm bg-dark text-light border-secondary" style="width:auto">
                    @foreach (['upcoming' => 'Upcoming', 'all' => 'All', 'confirmed' => 'Confirmed', 'completed' => 'Completed', 'cancelled' => 'Cancelled'] as $v => $l)
                        <option value="{{ $v }}" @selected($status === $v)>{{ $l }}</option>
                    @endforeach
                </select>
                @if ($arenas->count() > 1)
                    <select name="arena" class="form-select form-select-sm bg-dark text-light border-secondary" style="width:auto">
                        <option value="">All turfs</option>
                        @foreach ($arenas as $a)
                            <option value="{{ $a->id }}" @selected(request('arena') == $a->id)>{{ $a->name }}</option>
                        @endforeach
                    </select>
                @endif
                <input type="date" name="date" value="{{ request('date') }}"
                    class="form-control form-control-sm bg-dark text-light border-secondary" style="width:auto">
                <button class="btn btn-sm btn-main">Filter</button>
            </form>

            <div class="table-wrapper mt-0 table-responsive-turf">
                <table>
                    <thead>
                        <tr>
                            <th>Ref</th>
                            <th>Turf</th>
                            <th>Client Name</th>
                            <th>Client Phone</th>
                            <th>Client Email</th>
                            <th>Date</th>
                            <th>Time Slot</th>
                            <th>Amount</th>
                            <th>Status</th>
                            <th>Actions</th>
                        </tr>
                    </thead>

                    <tbody>
                        @forelse ($bookings as $b)
                            @php
                                $label = $b->status === 'cancelled' ? 'Cancelled' : ($b->hasBeenPlayed() ? 'Completed' : 'Confirmed');
                                $cls = ['Cancelled' => 'text-danger', 'Completed' => 'text-info', 'Confirmed' => 'text-success'][$label];
                            @endphp
                            <tr>
                                <td>{{ $b->reference }}</td>
                                <td>{{ $b->arena->name }}</td>
                                <td>{{ $b->user->name ?? 'Deleted user' }}</td>
                                <td>{{ $b->user->phone ?? '—' }}</td>
                                <td>{{ $b->user->email ?? '—' }}</td>
                                <td>{{ \Carbon\Carbon::parse($b->date)->format('M d, Y') }}</td>
                                <td>{{ $b->timeLabel() }}</td>
                                <td>KES {{ number_format($b->amount) }}</td>
                                <td><span class="{{ $cls }}">{{ $label }}</span></td>
                                <td>
                                    @if ($b->isActive() && $b->startsAt()->isFuture())
                                        <form action="{{ route('owner.bookings.cancel', $b) }}" method="POST">
                                            @csrf
                                            <button type="submit" class="btn btn-sm btn-danger"
                                                onclick="return confirm('Cancel this booking? The player will be emailed and the slot reopened.')">
                                                Cancel
                                            </button>
                                        </form>
                                    @else
                                        —
                                    @endif
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="10" class="text-center py-4 text-secondary">No bookings match these filters.</td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>

            <div class="mt-3 d-flex justify-content-center">
                {{ $bookings->links('pagination::bootstrap-5') }}
            </div>
        </div>
    </div>
@endsection
