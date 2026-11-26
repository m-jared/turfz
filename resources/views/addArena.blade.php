@extends('shared.layout')
@section('content')

    <div class="container py-5">
        <div class="row justify-content-center">
            <div class="col-md-8">

                <h1 class="text-center mb-4" style="color:#00c896; font-weight:700;">
                    List Your Turf
                </h1>

                <div class="card arena-card shadow-sm p-4">

                    {{-- Validation Errors --}}
                    @if ($errors->any())
                        <div class="alert alert-danger bg-danger text-white">
                            <ul class="mb-0">
                                @foreach ($errors->all() as $error)
                                    <li>{{ $error }}</li>
                                @endforeach
                            </ul>
                        </div>
                    @endif

                    <form action="{{ route('storeArena') }}" method="POST" enctype="multipart/form-data">
                        @csrf

                        {{-- Arena Name --}}
                        <div class="form-floating mb-3">
                            <input type="text" class="form-control bg-dark text-light border-secondary" id="name"
                                name="name" value="{{ old('name') }}" placeholder="Arena Name" required>
                            <label for="name" class="text-secondary">Arena Name*</label>
                        </div>

                        <div class="form-floating mb-3">
                            <input type="number" class="form-control bg-dark text-light border-secondary" id="capacity"
                                name="capacity" value="{{ old('capacity') }}" placeholder="capacity" required>
                            <label for="capacity" class="text-secondary">Capacity*</label>
                        </div>
                        <div class="form-floating mb-3">
                            <input type="text" class="form-control bg-dark text-light border-secondary" id="phone"
                                name="phone" value="{{ old('phone') }}" placeholder="phone" required>
                            <label for="phone" class="text-secondary">Phone* (e.g. 0712 345 678)</label>
                        </div>
                        <div class="form-floating mb-3">
                            <input type="email" class="form-control bg-dark text-light border-secondary" id="email"
                                name="email" value="{{ old('email') }}" placeholder="email" required>
                            <label for="email" class="text-secondary">Email*</label>
                        </div>
                        {{-- Location --}}
                        <div class="form-floating mb-3">
                            <input type="text" class="form-control bg-dark text-light border-secondary" id="location"
                                name="location" value="{{ old('location') }}" placeholder="Location" required>
                            <label for="location" class="text-secondary">Location / address*</label>
                        </div>

                        @include('shared.arena-location-fields', ['arena' => null])

                        {{-- Price --}}
                        <div class="form-floating mb-3">
                            <input type="number" class="form-control bg-dark text-light border-secondary" id="price"
                                name="price_per_hour" value="{{ old('price_per_hour') }}" min="0" placeholder="Price per Hour" required>
                            <label for="price" class="text-secondary">Price per Hour (KES)</label>
                        </div>

                        {{-- Description --}}
                        <div class="form-floating mb-3">
                            <textarea class="form-control bg-dark text-light border-secondary" id="description" name="description"
                                placeholder="Description" style="height: 130px;">{{ old('description') }}</textarea>
                            <label for="description" class="text-secondary">Description</label>
                        </div>

                        <div class=" mb-3">
                            <label for="opens_at" class=" form-label text-light">Opens at*</label>
                            <input type="time" class="form-control bg-dark text-light border-secondary" id="opens_at"
                                name="opens_at" value="{{ old('opens_at', '06:00') }}" required>
                        </div>
                        <div class=" mb-3">
                            <label for="closes_at" class="form-label text-light">Closes at*</label>
                            <input type="time" class="form-control bg-dark text-light border-secondary" id="closes_at"
                                name="closes_at" value="{{ old('closes_at', '23:00') }}" required>
                        </div>

                        <div class="mb-3">
                            <label class="text-light  mb-2">Has lights?*</label>
                            <div class="form-check">
                                <input class="form-check-input" type="radio" name="lights" id="lights_yes" value="yes"
                                    required @checked(old('lights') === 'yes')>
                                <label class="form-check-label text-light" for="lights_yes">
                                    Yes
                                </label>
                            </div>
                            <div class="form-check">
                                <input class="form-check-input" type="radio" name="lights" id="lights_no" value="no"
                                    required @checked(old('lights') === 'no')>
                                <label class="form-check-label text-light" for="lights_no">
                                    No
                                </label>
                            </div>
                        </div>

                        {{-- Images (Not floating because file inputs don't support floating) --}}
                        <div class="mb-3">
                            <label class="form-label text-light">Cover Image*</label>
                            <input type="file" class="form-control bg-dark text-light border-secondary"
                                name="image" accept="image/*" required>
                        </div>
                        <div class="mb-3">
                            <label class="form-label text-light">More photos (optional, up to {{ config('turfz.max_photos') - 1 }})</label>
                            <input type="file" class="form-control bg-dark text-light border-secondary"
                                name="photos[]" accept="image/*" multiple>
                            <small class="text-secondary">JPG, PNG or WebP, max 5 MB each. Large photos are resized automatically.</small>
                        </div>

                        <div class="form-check mb-3">
                            <input class="form-check-input" type="checkbox" name="generate_slots" id="generate_slots"
                                value="1" checked>
                            <label class="form-check-label text-light" for="generate_slots">
                                Create one-hour slots from the opening hours for the next {{ config('turfz.slot_generation_weeks') }} weeks
                            </label>
                        </div>
                        {{-- Social Media Links --}}
                        <div class="form-floating mb-3">
                            <input type="text" class="form-control bg-dark text-light border-secondary" id="instagram"
                                name="instagram" value="{{ old('instagram') }}" placeholder="Instagram Link">
                            <label for="instagram" class="text-secondary">Instagram Link</label>
                        </div>

                        <div class="form-floating mb-3">
                            <input type="text" class="form-control bg-dark text-light border-secondary" id="facebook"
                                name="facebook" value="{{ old('facebook') }}" placeholder="Facebook Link">
                            <label for="facebook" class="text-secondary">Facebook Link</label>
                        </div>

                        <div class="form-floating mb-3">
                            <input type="text" class="form-control bg-dark text-light border-secondary" id="whatsapp"
                                name="whatsapp" value="{{ old('whatsapp') }}" placeholder="WhatsApp Link">
                            <label for="whatsapp" class="text-secondary">WhatsApp Link</label>
                        </div>

                        <div class="form-floating mb-3">
                            <input type="text" class="form-control bg-dark text-light border-secondary" id="x_link"
                                name="x_link" value="{{ old('x_link') }}" placeholder="X (Twitter) Link">
                            <label for="x_link" class="text-secondary">X (Twitter) Link</label>
                        </div>




                        {{-- Submit Button --}}
                        <button type="submit" class="btn btn-main w-100 mt-3">
                            Create Turf
                        </button>

                    </form>

                </div>

            </div>
        </div>
    </div>

@endsection
