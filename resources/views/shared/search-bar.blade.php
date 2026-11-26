{{-- FR-05: the four search filters (location, date, time, maximum price). --}}
@php $f = $filters ?? request()->all(); @endphp
<form action="{{ route('showArenas') }}" method="GET" class="filter-card text-start" id="searchForm">
    <div class="row g-2 align-items-end">
        <div class="col-12 col-md-3">
            <label for="area">Area</label>
            <select name="area" id="area" class="form-select">
                <option value="">Any area{{ auth()->user()?->preferred_location ? ' (near '.auth()->user()->preferred_location.')' : '' }}</option>
                @foreach (array_keys(config('turfz.areas')) as $area)
                    <option value="{{ $area }}" @selected(($f['area'] ?? '') === $area)>{{ $area }}</option>
                @endforeach
            </select>
        </div>
        <div class="col-6 col-md-2">
            <label for="s_date">Date</label>
            <input type="date" name="date" id="s_date" class="form-control" min="{{ today()->toDateString() }}"
                value="{{ $f['date'] ?? '' }}">
        </div>
        <div class="col-6 col-md-2">
            <label for="s_time">Time</label>
            <input type="time" name="time" id="s_time" class="form-control" step="1800" value="{{ $f['time'] ?? '' }}">
        </div>
        <div class="col-6 col-md-2">
            <label for="max_price">Max price (KES/hr)</label>
            <input type="number" name="max_price" id="max_price" class="form-control" min="0" step="100"
                placeholder="e.g. 4000" value="{{ $f['max_price'] ?? '' }}">
        </div>
        <div class="col-6 col-md-3 d-flex gap-2">
            <button type="submit" class="btn btn-main flex-grow-1 py-2"><i class="bi bi-search"></i> Search</button>
            <button type="button" class="btn btn-outline-turf px-3" title="Use my current location"
                onclick="useMyLocation(this)"><i class="bi bi-crosshair"></i></button>
        </div>
    </div>
    <input type="hidden" name="lat" id="s_lat" value="{{ $f['lat'] ?? '' }}">
    <input type="hidden" name="lng" id="s_lng" value="{{ $f['lng'] ?? '' }}">
    @if (!empty($f['q']))
        <input type="hidden" name="q" value="{{ $f['q'] }}">
    @endif
    @if (!empty($f['sort']))
        <input type="hidden" name="sort" value="{{ $f['sort'] }}">
    @endif
    <small class="text-secondary d-block mt-2">
        <i class="bi bi-shield-lock"></i> Your location is only used to sort results and is never stored.
    </small>
</form>

@once
    @push('scripts')
        <script>
            function useMyLocation(btn) {
                if (!navigator.geolocation) { alert('Your browser cannot share its location.'); return; }
                btn.disabled = true;
                navigator.geolocation.getCurrentPosition(pos => {
                    document.getElementById('s_lat').value = pos.coords.latitude.toFixed(4);
                    document.getElementById('s_lng').value = pos.coords.longitude.toFixed(4);
                    document.getElementById('area').value = '';
                    document.getElementById('searchForm').submit();
                }, () => { btn.disabled = false; alert('Could not get your location. Choose an area instead.'); },
                { timeout: 8000 });
            }
            // Picking an area replaces a previously shared location.
            document.getElementById('area')?.addEventListener('change', () => {
                document.getElementById('s_lat').value = '';
                document.getElementById('s_lng').value = '';
            });
        </script>
    @endpush
@endonce
