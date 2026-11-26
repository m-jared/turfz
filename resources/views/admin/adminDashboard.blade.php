@extends('shared.layout')
@section('no_navbar', true)
@section('no_footer', true)

@section('content')
    <div class="admin-container">

        @include('shared.owner-sidebar')

        <!-- Main Content -->
        <div class="admin-content">

            <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-4">
                <h1 class="admin-title mb-0">Dashboard Overview</h1>
                @include('shared.period-filter')
            </div>

            @if ($arenas->isEmpty())
                <div class="stat-card text-center p-5">
                    <h4>Welcome to Turfz!</h4>
                    <p>List your first turf to start taking bookings.</p>
                    <a href="{{ route('addArena') }}" class="btn btn-main">+ Add your turf</a>
                </div>
            @else
                <!-- (1) Summary cards: how many bookings, how full and how much money (FR-11) -->
                <div class="row g-4">
                    <div class="col-6 col-lg-3">
                        <div class="stat-card h-100">
                            <h4>Bookings</h4>
                            <div class="stat-value">{{ $metrics['bookings'] }}</div>
                            <small class="text-secondary">{{ $bookingsCount }} today · {{ $metrics['cancelled'] }} cancelled in period</small>
                        </div>
                    </div>
                    <div class="col-6 col-lg-3">
                        <div class="stat-card h-100">
                            <h4>Utilisation</h4>
                            <div class="stat-value">{{ $metrics['utilisation'] !== null ? $metrics['utilisation'] . '%' : '—' }}</div>
                            <small class="text-secondary">Booked share of slots offered</small>
                        </div>
                    </div>
                    <div class="col-6 col-lg-3">
                        <div class="stat-card h-100">
                            <h4>Revenue</h4>
                            <div class="stat-value">KES {{ number_format($metrics['revenue']) }}</div>
                            <small class="text-secondary">Confirmed and completed bookings</small>
                        </div>
                    </div>
                    <div class="col-6 col-lg-3">
                        <div class="stat-card h-100">
                            <h4>Average Rating</h4>
                            <div class="stat-value">
                                {{ $metrics['rating'] ?? ($metrics['rating_all_time'] ?? '—') }}
                                @if ($metrics['rating'] || $metrics['rating_all_time'])<span class="stars fs-5">★</span>@endif
                            </div>
                            <small class="text-secondary">{{ $metrics['rating'] ? 'Reviews in this period' : 'All-time (no reviews in period)' }}</small>
                        </div>
                    </div>
                </div>
                <small class="text-secondary d-block mt-2">{{ $from->format('d M Y') }} – {{ $to->format('d M Y') }} · {{ $arenas->count() }} turf(s)</small>

                <div class="row g-4 mt-1">
                    <!-- (2) Demand heat map: seven-day forecast (FR-14) -->
                    <div class="col-xl-8">
                        <div class="table-wrapper mt-3">
                            <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
                                <h3 class="mb-0" style="color:#00c896;">Expected demand · next 7 days</h3>
                                <div class="d-flex gap-2">
                                    @if ($arenas->count() > 1)
                                        <form method="GET">
                                            @foreach (request()->except('arena') as $k => $v)
                                                <input type="hidden" name="{{ $k }}" value="{{ $v }}">
                                            @endforeach
                                            <select name="arena" class="form-select form-select-sm bg-dark text-light border-secondary" onchange="this.form.submit()">
                                                @foreach ($arenas as $a)
                                                    <option value="{{ $a->id }}" @selected($selected?->id === $a->id)>{{ $a->name }}</option>
                                                @endforeach
                                            </select>
                                        </form>
                                    @endif
                                    <form method="POST" action="{{ route('forecast.refresh') }}">
                                        @csrf
                                        <button class="btn btn-sm btn-outline-turf" title="Recalculate from your latest bookings"><i class="bi bi-arrow-repeat"></i> Refresh</button>
                                    </form>
                                </div>
                            </div>

                            @php
                                $hasForecast = collect($heatmap)->flatten()->filter(fn($v) => $v !== null)->isNotEmpty();
                                $startHour = $selected ? (int) substr($selected->opens_at, 0, 2) : 6;
                                $endHour = $selected ? max($startHour, (int) substr($selected->closes_at, 0, 2) - ($selected->closes_at === '00:00:00' ? 0 : 1)) : 23;
                                if ($selected && $selected->closes_at === '00:00:00') { $endHour = 23; }
                            @endphp

                            @if (!$hasForecast)
                                <p class="text-secondary mb-0">No forecast yet. The scheduling assistant learns from past bookings and
                                    updates every night. Once your turf has some booking history, busy and quiet hours will show here.</p>
                            @else
                                <div class="table-responsive-turf">
                                    <table class="heatmap">
                                        <thead>
                                            <tr>
                                                <th></th>
                                                @for ($h = $startHour; $h <= $endHour; $h++)
                                                    <th>{{ sprintf('%02d', $h) }}</th>
                                                @endfor
                                            </tr>
                                        </thead>
                                        <tbody>
                                            @foreach ($heatmap as $day => $hours)
                                                <tr>
                                                    <td class="day">{{ \Carbon\Carbon::parse($day)->format('D d') }}</td>
                                                    @for ($h = $startHour; $h <= $endHour; $h++)
                                                        @php $v = $hours[$h] ?? null; @endphp
                                                        <td class="cell"
                                                            style="background: {{ $v === null ? '#1f1f1f' : 'rgba(0,200,150,' . (0.12 + 0.88 * $v) . ')' }};
                                                                   {{ $v !== null && $v >= config('turfz.scheduler.high_demand') ? 'outline: 2px solid #ffc107;' : '' }}"
                                                            title="{{ \Carbon\Carbon::parse($day)->format('l') }} {{ sprintf('%02d:00', $h) }}: {{ $v === null ? 'no data' : round($v * 100) . '% expected' }}">
                                                        </td>
                                                    @endfor
                                                </tr>
                                            @endforeach
                                        </tbody>
                                    </table>
                                </div>
                                <div class="heat-legend small text-secondary mt-2">
                                    Quiet <span style="background: rgba(0,200,150,.15)"></span>
                                    <span style="background: rgba(0,200,150,.5)"></span>
                                    <span style="background: rgba(0,200,150,1)"></span> Busy &nbsp;
                                    <span style="background: rgba(0,200,150,1); outline: 2px solid #ffc107;"></span> High demand
                                    &nbsp; <span style="background:#1f1f1f"></span> No data
                                </div>
                            @endif
                        </div>
                    </div>

                    <!-- (3) Suggestion panel: accept or dismiss (NFR-08) -->
                    <div class="col-xl-4">
                        <div class="table-wrapper mt-3">
                            <h3 class="mb-3" style="color:#00c896;">Suggestions
                                @if ($suggestions->isNotEmpty())<small class="text-secondary fs-6">({{ $suggestions->count() }})</small>@endif
                            </h3>
                            <div style="max-height: 420px; overflow-y: auto;" class="pe-1">
                            @forelse ($suggestions as $s)
                                <div class="suggestion mb-2 {{ $s->type === 'shorten_hours' ? 'low' : '' }}">
                                    <small class="text-secondary">{{ $s->arena->name }}</small>
                                    <p class="mb-2">{{ $s->message }}</p>
                                    <div class="d-flex gap-2">
                                        <form method="POST" action="{{ route('suggestions.accept', $s) }}">
                                            @csrf
                                            <button class="btn btn-sm btn-main">{{ $s->type === 'shorten_hours' ? 'Close these slots' : 'Open slots' }}</button>
                                        </form>
                                        <form method="POST" action="{{ route('suggestions.dismiss', $s) }}">
                                            @csrf
                                            <button class="btn btn-sm btn-outline-secondary rounded-pill">Dismiss</button>
                                        </form>
                                    </div>
                                </div>
                            @empty
                                <p class="text-secondary mb-0">No suggestions right now. You'll see advice here when an hour is
                                    usually full or has been empty for weeks. Nothing changes unless you accept it.</p>
                            @endforelse
                            </div>
                        </div>
                    </div>
                </div>

                <!-- (4) Bookings table -->
                <div class="table-wrapper">
                    <div class="d-flex justify-content-between align-items-center mb-3">
                        <h3 class="mb-0" style="color:#00c896;">Upcoming bookings</h3>
                        <a href="{{ route('showAdminBookings') }}" class="btn btn-sm btn-main">View all</a>
                    </div>
                    <div class="table-responsive-turf">
                        <table>
                            <thead>
                                <tr>
                                    <th>Date</th>
                                    <th>Time</th>
                                    <th>Turf</th>
                                    <th>Player</th>
                                    <th>Phone</th>
                                    <th>Amount</th>
                                    <th>Ref</th>
                                </tr>
                            </thead>
                            <tbody>
                                @forelse ($upcoming as $b)
                                    <tr>
                                        <td>{{ \Carbon\Carbon::parse($b->date)->format('D, M d') }}</td>
                                        <td>{{ $b->timeLabel() }}</td>
                                        <td>{{ $b->arena->name }}</td>
                                        <td>{{ $b->user->name ?? 'Deleted user' }}</td>
                                        <td>{{ $b->user->phone ?? '—' }}</td>
                                        <td>KES {{ number_format($b->amount) }}</td>
                                        <td>{{ $b->reference }}</td>
                                    </tr>
                                @empty
                                    <tr>
                                        <td colspan="7" class="text-center py-4 text-secondary">No upcoming bookings yet.</td>
                                    </tr>
                                @endforelse
                            </tbody>
                        </table>
                    </div>
                </div>
            @endif
        </div>
    </div>
@endsection
