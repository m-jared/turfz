@extends('shared.layout')
@section('no_navbar', true)
@section('no_footer', true)

@section('content')
    <div class="admin-container">

        @include('shared.owner-sidebar')

        <!-- Main Content -->
        <div class="admin-content">

            <h1 class="admin-title">Edit Turf</h1>

            @if ($errors->any())
                <div class="alert alert-danger bg-danger text-white">
                    <ul class="mb-0">
                        @foreach ($errors->all() as $error)
                            <li>{{ $error }}</li>
                        @endforeach
                    </ul>
                </div>
            @endif

            <div class="card p-4" style="background:#111; border-radius:12px; border:1px solid #00c89630;">

                <form action="{{ route('editArena', $arena->id) }}" method="POST" enctype="multipart/form-data">
                    @csrf

                    <div class="row">
                        <div class="col-md-6 mb-3">
                            <label class="form-label text-light">Turf Name</label>
                            <input type="text" name="name" class="form-control bg-dark text-light"
                                value="{{ old('name', $arena->name) }}" required>
                        </div>
                        <div class="col-md-6 mb-3">
                            <label class="form-label text-light">Capacity</label>
                            <input type="number" class="form-control bg-dark text-light border-secondary" name="capacity"
                                value="{{ old('capacity', $arena->capacity) }}" required>
                        </div>
                        <div class="col-md-6 mb-3">
                            <label class="form-label text-light">Turf Phone</label>
                            <input type="text" name="phone" class="form-control bg-dark text-light"
                                value="{{ old('phone', $arena->phone) }}" required>
                        </div>
                        <div class="col-md-6 mb-3">
                            <label class="form-label text-light">Turf Email</label>
                            <input type="email" name="email" class="form-control bg-dark text-light"
                                value="{{ old('email', $arena->email) }}" required>
                        </div>
                    </div>

                    <!-- Location -->
                    <div class="mb-3">
                        <label class="form-label text-light">Location / address</label>
                        <input type="text" name="location" id="location" class="form-control bg-dark text-light"
                            value="{{ old('location', $arena->location) }}" required>
                    </div>
                    @include('shared.arena-location-fields', ['arena' => $arena])

                    <div class="row">
                        <div class="col-md-4 mb-3">
                            <label class="form-label text-light">Price per Hour (KES)</label>
                            <input type="number" name="price_per_hour" min="0" class="form-control bg-dark text-light"
                                value="{{ old('price_per_hour', (int) $arena->price_per_hour) }}" required>
                            <small class="text-secondary">Applies to new slots. Existing slots keep their price.</small>
                        </div>
                        <div class="col-md-4 mb-3">
                            <label for="opens_at" class="form-label text-light">Opens at*</label>
                            <input type="time" value="{{ old('opens_at', substr($arena->opens_at, 0, 5)) }}"
                                class="form-control bg-dark text-light border-secondary" id="opens_at" name="opens_at" required>
                        </div>
                        <div class="col-md-4 mb-3">
                            <label for="closes_at" class="form-label text-light">Closes at*</label>
                            <input type="time" value="{{ old('closes_at', substr($arena->closes_at, 0, 5)) }}"
                                class="form-control bg-dark text-light border-secondary" id="closes_at" name="closes_at" required>
                        </div>
                    </div>

                    <!-- Description -->
                    <div class="mb-3">
                        <label class="form-label text-light">Description</label>
                        <textarea name="description" rows="4" class="form-control bg-dark text-light">{{ old('description', $arena->description) }}</textarea>
                    </div>

                    <div class="mb-3">
                        <label class="text-light mb-2">Has lights?*</label>
                        @php $lights = old('lights', strtolower((string) $arena->headlights)); @endphp
                        <div class="form-check">
                            <input class="form-check-input" type="radio" name="lights" id="lights_yes" value="yes"
                                required @checked($lights === 'yes')>
                            <label class="form-check-label text-light" for="lights_yes">Yes</label>
                        </div>
                        <div class="form-check">
                            <input class="form-check-input" type="radio" name="lights" id="lights_no" value="no"
                                required @checked($lights === 'no')>
                            <label class="form-check-label text-light" for="lights_no">No</label>
                        </div>
                    </div>

                    <!-- Images -->
                    <div class="row">
                        <div class="col-md-6 mb-3">
                            <label class="form-label text-light">Replace cover image</label>
                            <input type="file" name="image" accept="image/*" class="form-control bg-dark text-light">
                            @if ($arena->main_image)
                                <img src="{{ asset('storage/' . $arena->main_image) }}" alt="Cover" width="180"
                                    class="rounded mt-2">
                            @endif
                        </div>
                        <div class="col-md-6 mb-3">
                            <label class="form-label text-light">Add photos ({{ $arena->photoCount() }} of
                                {{ config('turfz.max_photos') }} used)</label>
                            <input type="file" name="photos[]" accept="image/*" multiple
                                class="form-control bg-dark text-light" @disabled($arena->photoCount() >= config('turfz.max_photos'))>
                            <small class="text-secondary">Max 5 MB each.</small>
                        </div>
                    </div>

                    <div class="row">
                        <div class="col-md-6 mb-3">
                            <label for="instagram" class="text-light">Instagram Link</label>
                            <input type="text" value="{{ old('instagram', $arena->instagram) }}"
                                class="form-control bg-dark text-light border-secondary" id="instagram" name="instagram">
                        </div>
                        <div class="col-md-6 mb-3">
                            <label for="facebook" class="text-light">Facebook Link</label>
                            <input type="text" value="{{ old('facebook', $arena->facebook) }}"
                                class="form-control bg-dark text-light border-secondary" id="facebook" name="facebook">
                        </div>
                        <div class="col-md-6 mb-3">
                            <label for="whatsapp" class="text-light">WhatsApp Link</label>
                            <input type="text" value="{{ old('whatsapp', $arena->whatsapp) }}"
                                class="form-control bg-dark text-light border-secondary" id="whatsapp" name="whatsapp">
                        </div>
                        <div class="col-md-6 mb-3">
                            <label for="x_link" class="text-light">X (Twitter) Link</label>
                            <input type="text" value="{{ old('x_link', $arena->x) }}"
                                class="form-control bg-dark text-light border-secondary" id="x_link" name="x_link">
                        </div>
                    </div>

                    <!-- Submit -->
                    <button type="submit" class="btn btn-main mt-3 w-100">Update Turf</button>
                </form>
            </div>

            @if ($arena->photos->isNotEmpty())
                <div class="table-wrapper">
                    <h3 class="mb-3" style="color:#00c896;">Gallery</h3>
                    <div class="row g-3">
                        @foreach ($arena->photos as $photo)
                            <div class="col-6 col-md-3">
                                <img src="{{ $photo->url() }}" class="w-100 rounded" style="height:120px; object-fit:cover;" alt="Photo">
                                <form action="{{ route('photos.destroy', $photo) }}" method="POST" class="mt-1">
                                    @csrf
                                    @method('DELETE')
                                    <button class="btn btn-sm btn-danger w-100" onclick="return confirm('Remove this photo?')">Remove</button>
                                </form>
                            </div>
                        @endforeach
                    </div>
                </div>
            @endif
        </div>
    </div>
@endsection
