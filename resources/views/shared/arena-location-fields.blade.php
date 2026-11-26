{{-- FR-03 / IR-04: map coordinates so distance can be computed with Haversine (no paid map API). --}}
<div class="mb-3 p-3 rounded" style="border: 1px solid #333;">
    <label class="form-label text-light mb-1">Map coordinates*</label>
    <small class="text-secondary d-block mb-2">Choose the nearest area to fill these in, use your current location
        while at the turf, or paste them from Google Maps (right-click the pitch → the first numbers).</small>
    <div class="row g-2">
        <div class="col-md-5">
            <select id="areaPicker" class="form-select bg-dark text-light border-secondary">
                <option value="">Nearest area…</option>
                @foreach ($areas as $name => $coords)
                    <option value="{{ $coords[0] }},{{ $coords[1] }}">{{ $name }}</option>
                @endforeach
            </select>
        </div>
        <div class="col-6 col-md-3">
            <input type="number" step="0.0000001" name="latitude" id="latitude" placeholder="Latitude"
                class="form-control bg-dark text-light border-secondary" value="{{ old('latitude', $arena->latitude ?? '') }}"
                required>
        </div>
        <div class="col-6 col-md-3">
            <input type="number" step="0.0000001" name="longitude" id="longitude" placeholder="Longitude"
                class="form-control bg-dark text-light border-secondary"
                value="{{ old('longitude', $arena->longitude ?? '') }}" required>
        </div>
        <div class="col-md-1 d-grid">
            <button type="button" class="btn btn-outline-success" title="Use my current location"
                onclick="fillMyLocation(this)"><i class="bi bi-crosshair"></i></button>
        </div>
    </div>
</div>

@push('scripts')
    <script>
        document.getElementById('areaPicker').addEventListener('change', e => {
            if (!e.target.value) return;
            const [lat, lng] = e.target.value.split(',');
            document.getElementById('latitude').value = lat;
            document.getElementById('longitude').value = lng;
            const loc = document.getElementById('location');
            if (loc && !loc.value) loc.value = e.target.options[e.target.selectedIndex].text + ', Nairobi';
        });

        function fillMyLocation(btn) {
            if (!navigator.geolocation) return alert('Your browser cannot share its location.');
            btn.disabled = true;
            navigator.geolocation.getCurrentPosition(p => {
                document.getElementById('latitude').value = p.coords.latitude.toFixed(7);
                document.getElementById('longitude').value = p.coords.longitude.toFixed(7);
                btn.disabled = false;
            }, () => { btn.disabled = false; alert('Could not get your location.'); }, { timeout: 8000 });
        }
    </script>
@endpush
