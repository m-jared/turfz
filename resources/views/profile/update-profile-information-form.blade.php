<div class="card bg-dark text-light shadow-sm mb-4">
    <div class="card-body">

        <h5 class="mb-3">{{ __('Profile Information') }}</h5>
        <p class="text-light small mb-4">
            {{ __('Update your account\'s profile information and email address.') }}
        </p>

        <form wire:submit.prevent="updateProfileInformation">

            <!-- Profile Photo -->
            @if (Laravel\Jetstream\Jetstream::managesProfilePhotos())
                <div x-data="{ photoName: null, photoPreview: null }" class="mb-3">
                    <input type="file" id="photo" class="d-none" wire:model.live="photo" x-ref="photo"
                        x-on:change="
                            photoName = $refs.photo.files[0].name;
                            const reader = new FileReader();
                            reader.onload = (e) => { photoPreview = e.target.result; };
                            reader.readAsDataURL($refs.photo.files[0]);
                        " />

                    <label class="form-label">{{ __('Photo') }}</label>

                    <!-- Current Profile Photo -->
                    <div class="mt-2" x-show="! photoPreview">
                        <img src="{{ $this->user->profile_photo_url }}" alt="{{ $this->user->name }}"
                            class="rounded-circle" style="width: 80px; height: 80px; object-fit: cover;">
                    </div>

                    <!-- New Profile Photo Preview -->
                    <div class="mt-2" x-show="photoPreview" style="display: none;">
                        <span class="d-block rounded-circle"
                            style="width: 80px; height: 80px; background-size: cover; background-position: center;"
                            x-bind:style="'background-image: url(\'' + photoPreview + '\');'">
                        </span>
                    </div>

                    <button type="button" class="btn btn-secondary mt-2 me-2" x-on:click.prevent="$refs.photo.click()">
                        {{ __('Select A New Photo') }}
                    </button>

                    @if ($this->user->profile_photo_path)
                        <button type="button" class="btn btn-secondary mt-2" wire:click="deleteProfilePhoto">
                            {{ __('Remove Photo') }}
                        </button>
                    @endif

                    <x-input-error for="photo" class="mt-2 text-light" />
                </div>
            @endif

            <!-- Name -->
            <div class="mb-3">
                <label for="name" class="form-label">{{ __('Name') }}</label>
                <input id="name" type="text" class="form-control bg-dark text-light border-light"
                    wire:model="state.name" required autocomplete="name">
                <x-input-error for="name" class="mt-2 text-light" />
            </div>

            <!-- Email -->
            <div class="mb-3">
                <label for="email" class="form-label">{{ __('Email') }}</label>
                <input id="email" type="email" class="form-control bg-dark text-light border-light"
                    wire:model="state.email" required autocomplete="username">
                <x-input-error for="email" class="mt-2 text-light" />

                @if (Laravel\Fortify\Features::enabled(Laravel\Fortify\Features::emailVerification()) &&
                        !$this->user->hasVerifiedEmail())
                    <p class="text-light small mt-2">
                        {{ __('Your email address is unverified.') }}
                        <button type="button" class="btn btn-link p-0 text-info text-decoration-none"
                            wire:click.prevent="sendEmailVerification">
                            {{ __('Click here to re-send the verification email.') }}
                        </button>
                    </p>

                    @if ($this->verificationLinkSent)
                        <p class="mt-2 text-success small">
                            {{ __('A new verification link has been sent to your email address.') }}
                        </p>
                    @endif
                @endif
            </div>

            <!-- Phone (DR-02: stored as +254…) -->
            <div class="mb-3">
                <label for="phone" class="form-label">{{ __('Phone') }}</label>
                <input id="phone" type="tel" class="form-control bg-dark text-light border-light"
                    wire:model="state.phone" required autocomplete="tel" placeholder="0712 345 678">
                <x-input-error for="phone" class="mt-2 text-light" />
            </div>

            <!-- Preferred area (DR-01: area level only) -->
            <div class="mb-3">
                <label for="preferred_location" class="form-label">{{ __('Preferred area') }}</label>
                <select id="preferred_location" class="form-select bg-dark text-light border-light"
                    wire:model="state.preferred_location">
                    <option value="">{{ __('Not set') }}</option>
                    @foreach (array_keys(config('turfz.areas')) as $area)
                        <option value="{{ $area }}">{{ $area }}</option>
                    @endforeach
                </select>
                <small class="text-secondary">Used to suggest turfs near you. We never store your live GPS location.</small>
                <x-input-error for="preferred_location" class="mt-2 text-light" />
            </div>

            <div class="d-flex align-items-center gap-2 mt-3">
                <x-action-message class="text-success me-3" on="saved">
                    {{ __('Saved.') }}
                </x-action-message>

                <button type="submit" class="btn btn-primary" wire:loading.attr="disabled" wire:target="photo">
                    {{ __('Save') }}
                </button>
            </div>

        </form>
    </div>
</div>
