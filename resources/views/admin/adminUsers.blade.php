@extends('shared.layout')
@section('no_navbar', true)
@section('no_footer', true)

@section('content')
    <div class="admin-container">

        @include('shared.owner-sidebar')

        <div class="admin-content">

            <h1 class="admin-title">Customers</h1>

            <div class="table-wrapper mt-0 table-responsive-turf">
                <h3 class="mb-3" style="color:#00c896;">Players who have booked your turfs</h3>

                <table>
                    <thead>
                        <tr>
                            <th>Name</th>
                            <th>Email</th>
                            <th>Phone</th>
                            <th>Bookings</th>
                            <th>Cancelled</th>
                            <th>Total spent</th>
                            <th>Last booking</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse ($customers as $c)
                            <tr>
                                <td>{{ $c->user->name ?? 'Deleted user' }}</td>
                                <td>{{ $c->user->email ?? '—' }}</td>
                                <td>{{ $c->user->phone ?: '—' }}</td>
                                <td>{{ $c->bookings }}</td>
                                <td>{{ $c->cancelled }}</td>
                                <td>KES {{ number_format($c->spent) }}</td>
                                <td>{{ \Carbon\Carbon::parse($c->last)->format('M d, Y') }}</td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="7" class="text-center py-4 text-secondary">No customers yet.</td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </div>
@endsection
