@extends('shared.layout')
@section('no_navbar', true)
@section('no_footer', true)

@section('content')
    <div class="admin-container">

        @include('shared.owner-sidebar')

        <div class="admin-content">
            <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
                <h1 class="admin-title mb-0">Time Slots · {{ $arena->name }}</h1>
                <a href="{{ route('showOneArena', $arena->id) }}" class="btn btn-sm btn-outline-light">See what players see</a>
            </div>

            @if ($errors->any())
                <div class="alert alert-danger bg-danger text-white">
                    <ul class="mb-0">
                        @foreach ($errors->all() as $error)
                            <li>{{ $error }}</li>
                        @endforeach
                    </ul>
                </div>
            @endif

            <div class="row g-4">
                <!-- Bulk generation from opening hours -->
                <div class="col-xl-7">
                    <div class="stat-card h-100">
                        <h4 class="text-white">Generate slots</h4>
                        <p class="small">Creates slots from your opening hours. Slots that already exist are left as they are.</p>
                        <form method="POST" action="{{ route('slots.generate', $arena) }}">
                            @csrf
                            <div class="row g-2">
                                <div class="col-6 col-md-4">
                                    <label class="small">Starting</label>
                                    <input type="date" name="from" class="form-control bg-dark text-light border-secondary"
                                        min="{{ today()->toDateString() }}" value="{{ old('from', today()->toDateString()) }}" required>
                                </div>
                                <div class="col-6 col-md-2">
                                    <label class="small">Weeks</label>
                                    <input type="number" name="weeks" min="1" max="12" class="form-control bg-dark text-light border-secondary"
                                        value="{{ old('weeks', 4) }}" required>
                                </div>
                                <div class="col-6 col-md-3">
                                    <label class="small">Slot length</label>
                                    <select name="minutes" class="form-select bg-dark text-light border-secondary">
                                        @foreach ([60 => '1 hour', 90 => '1½ hours', 120 => '2 hours', 30 => '30 min'] as $m => $l)
                                            <option value="{{ $m }}" @selected(old('minutes', 60) == $m)>{{ $l }}</option>
                                        @endforeach
                                    </select>
                                </div>
                                <div class="col-6 col-md-3">
                                    <label class="small">Price per slot (KES)</label>
                                    <input type="number" name="price" min="0" class="form-control bg-dark text-light border-secondary"
                                        placeholder="{{ (int) $arena->price_per_hour }}/hr" value="{{ old('price') }}">
                                </div>
                                <div class="col-6 col-md-3">
                                    <label class="small">From</label>
                                    <input type="time" name="opens_at" class="form-control bg-dark text-light border-secondary"
                                        value="{{ old('opens_at', substr($arena->opens_at, 0, 5)) }}">
                                </div>
                                <div class="col-6 col-md-3">
                                    <label class="small">Until</label>
                                    <input type="time" name="closes_at" class="form-control bg-dark text-light border-secondary"
                                        value="{{ old('closes_at', substr($arena->closes_at, 0, 5)) }}">
                                </div>
                                <div class="col-12 col-md-6">
                                    <label class="small d-block">Days</label>
                                    @foreach (['Sun', 'Mon', 'Tue', 'Wed', 'Thu', 'Fri', 'Sat'] as $i => $d)
                                        <input type="checkbox" class="btn-check" name="weekdays[]" value="{{ $i }}" id="wd{{ $i }}" checked>
                                        <label class="btn btn-sm btn-outline-success mb-1" for="wd{{ $i }}">{{ $d }}</label>
                                    @endforeach
                                </div>
                            </div>
                            <button class="btn btn-main mt-3">Generate slots</button>
                        </form>
                    </div>
                </div>

                <!-- Single slot -->
                <div class="col-xl-5">
                    <div class="stat-card h-100">
                        <h4 class="text-white">Add a single slot</h4>
                        <form method="POST" action="{{ route('slots.store', $arena) }}">
                            @csrf
                            <div class="row g-2">
                                <div class="col-12">
                                    <label class="small">Date</label>
                                    <input type="date" name="date" class="form-control bg-dark text-light border-secondary"
                                        min="{{ today()->toDateString() }}" value="{{ old('date', $from->toDateString()) }}" required>
                                </div>
                                <div class="col-4">
                                    <label class="small">Start</label>
                                    <input type="time" name="start_time" class="form-control bg-dark text-light border-secondary"
                                        value="{{ old('start_time') }}" required>
                                </div>
                                <div class="col-4">
                                    <label class="small">End</label>
                                    <input type="time" name="end_time" class="form-control bg-dark text-light border-secondary"
                                        value="{{ old('end_time') }}" required>
                                </div>
                                <div class="col-4">
                                    <label class="small">Price</label>
                                    <input type="number" name="price" min="0" class="form-control bg-dark text-light border-secondary"
                                        value="{{ old('price', (int) $arena->price_per_hour) }}" required>
                                </div>
                            </div>
                            <button class="btn btn-main mt-3">Add slot</button>
                        </form>
                    </div>
                </div>
            </div>

            <!-- Week view -->
            <div class="table-wrapper">
                <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
                    <h3 class="mb-0" style="color:#00c896;">{{ $from->format('D d M') }} – {{ $to->format('D d M Y') }}</h3>
                    <div class="d-flex gap-2">
                        <a class="btn btn-sm btn-outline-light" href="{{ route('slots.index', [$arena, 'from' => $from->copy()->subDays(7)->toDateString()]) }}">‹ Previous</a>
                        <a class="btn btn-sm btn-outline-light" href="{{ route('slots.index', $arena) }}">Today</a>
                        <a class="btn btn-sm btn-outline-light" href="{{ route('slots.index', [$arena, 'from' => $from->copy()->addDays(7)->toDateString()]) }}">Next ›</a>
                    </div>
                </div>

                @for ($d = $from->copy(); $d->lte($to); $d->addDay())
                    @php $daySlots = $slots[$d->toDateString()] ?? collect(); @endphp
                    <div class="mb-3">
                        <h6 class="text-light mb-2">{{ $d->format('l, d M') }}
                            <small class="text-secondary">· {{ $daySlots->where('status', 'open')->count() }} open,
                                {{ $daySlots->where('status', 'booked')->count() }} booked,
                                {{ $daySlots->where('status', 'blocked')->count() }} blocked</small>
                        </h6>
                        @if ($daySlots->isEmpty())
                            <small class="text-secondary">No slots.</small>
                        @else
                            <div class="d-flex flex-wrap gap-2">
                                @foreach ($daySlots as $slot)
                                    @php
                                        $color = ['open' => '#00c896', 'booked' => '#3b82f6', 'blocked' => '#666'][$slot->status];
                                    @endphp
                                    <div class="p-2 rounded" style="border:1px solid {{ $color }}; min-width: 150px; background:#161616;">
                                        <div class="d-flex justify-content-between">
                                            <strong>{{ $slot->label() }}</strong>
                                            <small style="color: {{ $color }}">{{ ucfirst($slot->status) }}</small>
                                        </div>
                                        <small class="text-secondary">KES {{ number_format($slot->price) }}</small>
                                        @if ($slot->status === 'booked' && $slot->booking)
                                            <div class="small">{{ $slot->booking->user->name ?? 'Player' }}</div>
                                        @endif
                                        @if ($slot->status !== 'booked')
                                            <div class="d-flex gap-1 mt-1">
                                                <button type="button" class="btn btn-sm btn-outline-light py-0 px-2"
                                                    onclick="editSlot({{ $slot->id }}, '{{ $slot->date }}', '{{ substr($slot->start_time, 0, 5) }}', '{{ substr($slot->end_time, 0, 5) }}', {{ (float) $slot->price }})">Edit</button>
                                                <form method="POST" action="{{ route($slot->status === 'blocked' ? 'slots.unblock' : 'slots.block', $slot) }}">
                                                    @csrf
                                                    <button class="btn btn-sm btn-outline-warning py-0 px-2">{{ $slot->status === 'blocked' ? 'Open' : 'Block' }}</button>
                                                </form>
                                                <form method="POST" action="{{ route('slots.destroy', $slot) }}">
                                                    @csrf
                                                    @method('DELETE')
                                                    <button class="btn btn-sm btn-outline-danger py-0 px-2" onclick="return confirm('Delete this slot?')">✕</button>
                                                </form>
                                            </div>
                                        @endif
                                    </div>
                                @endforeach
                            </div>
                        @endif
                    </div>
                @endfor
            </div>
        </div>
    </div>

    <!-- Edit slot modal -->
    <div id="editModal" class="turfz-modal-backdrop" style="display:none;">
        <div class="edit-modal">
            <h4>Edit Slot</h4>
            <form id="editSlotForm" method="POST">
                @csrf
                @method('PUT')
                <label>Date</label>
                <input type="date" name="date" id="editDate" required>
                <label>Start Time</label>
                <input type="time" name="start_time" id="editStart" required>
                <label>End Time</label>
                <input type="time" name="end_time" id="editEnd" required>
                <label>Price (KES)</label>
                <input type="number" name="price" id="editPrice" min="0" required>
                <div class="modal-actions">
                    <button type="submit" class="btn btn-main">Save Changes</button>
                    <button type="button" class="btn btn-danger" onclick="document.getElementById('editModal').style.display='none'">Cancel</button>
                </div>
            </form>
        </div>
    </div>
@endsection

@push('scripts')
    <script>
        function editSlot(id, date, start, end, price) {
            document.getElementById('editModal').style.display = 'flex';
            document.getElementById('editDate').value = date;
            document.getElementById('editStart').value = start;
            document.getElementById('editEnd').value = end;
            document.getElementById('editPrice').value = price;
            document.getElementById('editSlotForm').action = @json(url('/owner/slots')) + '/' + id;
        }
    </script>
@endpush
