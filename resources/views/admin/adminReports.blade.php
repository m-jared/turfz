@extends('shared.layout')
@section('no_navbar', true)
@section('no_footer', true)

@section('content')
    <div class="admin-container">

        @include('shared.owner-sidebar')

        <div class="admin-content">

            <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-4">
                <h1 class="admin-title mb-0">Reports</h1>
                @include('shared.period-filter')
            </div>

            <div class="row g-4">
                <div class="col-6 col-lg-3">
                    <div class="stat-card h-100">
                        <h4>Total Revenue</h4>
                        <div class="stat-value">KES {{ number_format($metrics['revenue']) }}</div>
                    </div>
                </div>
                <div class="col-6 col-lg-3">
                    <div class="stat-card h-100">
                        <h4>Most Booked Turf</h4>
                        <div class="stat-value" style="font-size:1.3rem">{{ $byArena->first()->name ?? '—' }}</div>
                    </div>
                </div>
                <div class="col-6 col-lg-3">
                    <div class="stat-card h-100">
                        <h4>Peak Day · Hour</h4>
                        <div class="stat-value" style="font-size:1.3rem">{{ $peakDay ?? '—' }}{{ $peakHour ? ' · ' . $peakHour : '' }}</div>
                    </div>
                </div>
                <div class="col-6 col-lg-3">
                    <div class="stat-card h-100">
                        <h4>Cancellation Rate</h4>
                        <div class="stat-value">{{ $cancellationRate !== null ? $cancellationRate . '%' : '—' }}</div>
                    </div>
                </div>
            </div>

            <div class="row g-4">
                <div class="col-lg-6">
                    <div class="table-wrapper">
                        <h3 class="mb-3" style="color:#00c896;">Revenue trend · last 6 months</h3>
                        @php $maxMonth = max(1, max($months)); @endphp
                        @foreach ($months as $month => $amount)
                            <div class="d-flex align-items-center gap-2 mb-2">
                                <span style="width: 70px" class="small">{{ \Carbon\Carbon::parse($month . '-01')->format('M Y') }}</span>
                                <div class="bar-track flex-grow-1">
                                    <div class="bar" style="width: {{ $amount / $maxMonth * 100 }}%"></div>
                                </div>
                                <span class="small text-nowrap" style="width: 100px; text-align:right">KES {{ number_format($amount) }}</span>
                            </div>
                        @endforeach
                    </div>
                </div>

                <div class="col-lg-6">
                    <div class="table-wrapper table-responsive-turf">
                        <h3 class="mb-3" style="color:#00c896;">By turf</h3>
                        <table>
                            <thead>
                                <tr>
                                    <th>Turf</th>
                                    <th>Bookings</th>
                                    <th>Revenue</th>
                                </tr>
                            </thead>
                            <tbody>
                                @forelse ($byArena as $row)
                                    <tr>
                                        <td>{{ $row->name }}</td>
                                        <td>{{ $row->bookings }}</td>
                                        <td>KES {{ number_format($row->revenue) }}</td>
                                    </tr>
                                @empty
                                    <tr>
                                        <td colspan="3" class="text-center text-secondary py-3">No bookings in this period.</td>
                                    </tr>
                                @endforelse
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>

            <div class="table-wrapper">
                <h3 class="mb-2" style="color:#00c896;">Summary</h3>
                <p class="mb-1">{{ $from->format('d M Y') }} – {{ $to->format('d M Y') }}: {{ $metrics['bookings'] }} bookings,
                    {{ $metrics['cancelled'] }} cancellations,
                    utilisation {{ $metrics['utilisation'] !== null ? $metrics['utilisation'] . '%' : 'n/a' }},
                    average rating {{ $metrics['rating'] ?? ($metrics['rating_all_time'] ?? 'n/a') }}.</p>
            </div>
        </div>
    </div>
@endsection
