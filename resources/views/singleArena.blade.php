@extends('shared.layout')
@section('title', $arena->name . ' | Turfz')

@section('content')
    <div class="container my-5">
        @unless ($arena->is_active)
            <div class="alert alert-warning">This turf is hidden from search. Only you can see this page.</div>
        @endunless

        {{-- Figure 5.4: the message names the lost slot and offers the nearest open alternatives --}}
        @if (session('slot_taken'))
            <div class="alert alert-warning bg-dark text-light border-warning">
                <h5 class="text-warning mb-1"><i class="bi bi-exclamation-triangle"></i> {{ session('slot_taken')['message'] }}</h5>
                <p class="mb-2">The {{ session('slot_taken')['slot'] }} slot is no longer available.
                    @if ($alternatives->isNotEmpty())
                        Here are the closest open slots:
                    @else
                        There are no other open slots nearby on this day.
                    @endif
                </p>
                @if ($alternatives->isNotEmpty())
                    <div class="d-flex flex-wrap gap-2">
                        @foreach ($alternatives as $alt)
                            <form action="{{ route('bookings.store') }}" method="POST">
                                @csrf
                                <input type="hidden" name="time_slot_id" value="{{ $alt->id }}">
                                <button type="submit" class="btn btn-sm btn-outline-turf">
                                    {{ $alt->arena_id === $arena->id ? '' : $alt->arena->name . ' · ' }}{{ $alt->label() }}
                                    · KES {{ number_format($alt->price) }}
                                </button>
                            </form>
                        @endforeach
                    </div>
                @endif
            </div>
        @endif

        <div class="row g-4">
            <h3 class="text-success text-center mb-2">{{ $arena->name }}</h3>
            <p class="text-center text-secondary mt-0">
                <i class="bi bi-geo-alt-fill"></i> {{ $arena->location }}
                @if ($arena->reviews_avg_rating)
                    &nbsp;·&nbsp; <span class="stars">★ {{ round($arena->reviews_avg_rating, 1) }}</span>
                    ({{ $arena->reviews_count }} review{{ $arena->reviews_count === 1 ? '' : 's' }})
                @endif
            </p>

            <!-- Left Column: Slot calendar and booking (FR-06, FR-07) -->
            <div class="col-lg-7">
                <div class="card bg-dark text-light p-4 shadow-sm">
                    <h4 class="text-success mb-3">Book {{ $arena->name }}</h4>

                    <!-- Date strip: next 14 days -->
                    <div class="date-strip mb-3">
                        @for ($i = 0; $i < 14; $i++)
                            @php $d = today()->addDays($i)->toDateString(); @endphp
                            <a href="{{ route('showOneArena', ['arena' => $arena->id, 'date' => $d]) }}"
                                class="date-pill {{ $d === $date ? 'active' : '' }}">
                                <small>{{ $i === 0 ? 'Today' : \Carbon\Carbon::parse($d)->format('D') }}</small>
                                {{ \Carbon\Carbon::parse($d)->format('d M') }}
                                <small>{{ ($openDays[$d] ?? 0) ? $openDays[$d] . ' free' : '—' }}</small>
                            </a>
                        @endfor
                    </div>
                    <form method="GET" action="{{ route('showOneArena', $arena->id) }}" class="d-flex gap-2 mb-3">
                        <input type="date" name="date" class="form-control form-control-sm bg-dark text-light border-secondary"
                            min="{{ today()->toDateString() }}" value="{{ $date }}">
                        <button class="btn btn-sm btn-outline-success text-nowrap">Go to date</button>
                    </form>

                    <div class="slot-legend small text-secondary mb-3">
                        <span style="border: 1px solid #00c896;"></span> Open &nbsp;
                        <span style="background: #00c896;"></span> Selected &nbsp;
                        <span style="background: #161616; border: 1px solid #333;"></span> Booked / closed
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

                    @if ($slots->isEmpty())
                        <p class="text-secondary my-4 text-center">
                            No slots have been published for {{ \Carbon\Carbon::parse($date)->format('l, d M') }}.
                            Try another day.
                        </p>
                    @else
                        <form action="{{ route('bookings.store') }}" method="POST" id="bookingForm">
                            @csrf
                            <div class="slot-grid mb-4">
                                @foreach ($slots as $slot)
                                    @php $available = $slot->isBookable(); @endphp
                                    @if ($available)
                                        <input type="radio" class="btn-check" name="time_slot_id" id="slot{{ $slot->id }}"
                                            value="{{ $slot->id }}" autocomplete="off" required
                                            data-label="{{ $slot->label() }}" data-price="{{ number_format($slot->price) }}">
                                        <label class="slot-btn" for="slot{{ $slot->id }}">
                                            {{ $slot->label() }}
                                            <small>KES {{ number_format($slot->price) }}</small>
                                        </label>
                                    @else
                                        <div class="slot-btn unavailable" aria-disabled="true"
                                            title="{{ $slot->status === 'booked' ? 'Booked' : ($slot->status === 'blocked' ? 'Closed by the owner' : 'Already started') }}">
                                            {{ $slot->label() }}
                                            <small>{{ $slot->status === 'booked' ? 'Booked' : ($slot->status === 'blocked' ? 'Closed' : 'Past') }}</small>
                                        </div>
                                    @endif
                                @endforeach
                            </div>

                            @auth
                                @if (Auth::user()->isPlayer())
                                    <div id="selectionSummary" class="text-secondary small mb-2">Select an open slot.</div>
                                    <button type="submit" class="btn btn-main w-100" id="confirmBtn" disabled>
                                        Confirm booking
                                    </button>
                                    <small class="text-secondary d-block mt-2">
                                        Free cancellation up to {{ config('turfz.cancellation_cutoff_hours') }} hours before
                                        kick-off. Pay at the turf.
                                    </small>
                                @else
                                    <p class="text-secondary mb-0">Owner accounts can't book slots. Sign in with a player
                                        account to book.</p>
                                @endif
                            @else
                                <a href="{{ route('login') }}" class="btn btn-main w-100">Log in to book</a>
                                <p class="text-center small mt-2 mb-0">New here? <a href="{{ route('register') }}"
                                        class="text-info">Create a player account</a></p>
                            @endauth
                        </form>
                    @endif
                </div>

                <!-- Reviews (FR-10) -->
                <div class="card bg-dark text-light p-4 shadow-sm mt-4">
                    <h4 class="text-success mb-3">Reviews</h4>

                    @if ($canReview)
                        <form action="{{ route('reviews.store', $arena) }}" method="POST" class="mb-4">
                            @csrf
                            <label class="form-label">Rate your game here</label>
                            <div class="mb-2">
                                @for ($i = 5; $i >= 1; $i--)
                                    <input type="radio" class="btn-check" name="rating" id="rate{{ $i }}"
                                        value="{{ $i }}" required>
                                    <label class="btn btn-sm btn-outline-warning me-1" for="rate{{ $i }}">
                                        {{ $i }} ★</label>
                                @endfor
                            </div>
                            <textarea name="comment" rows="2" maxlength="1000"
                                class="form-control bg-dark text-light border-secondary mb-2" placeholder="Tell other players about the pitch (optional)"></textarea>
                            <button class="btn btn-main btn-sm">Post review</button>
                        </form>
                    @endif

                    @forelse ($arena->reviews as $review)
                        @if ($loop->index === 5)
                            <div class="collapse" id="moreReviews">
                        @endif
                        <div class="border-bottom border-secondary pb-2 mb-2">
                            <div class="d-flex justify-content-between">
                                <strong>{{ $review->user->name ?? 'Player' }}</strong>
                                <span class="stars">{{ str_repeat('★', $review->rating) }}<span
                                        class="text-secondary">{{ str_repeat('★', 5 - $review->rating) }}</span></span>
                            </div>
                            @if ($review->comment)
                                <p class="mb-1">{{ $review->comment }}</p>
                            @endif
                            <small class="text-secondary">{{ $review->created_at->diffForHumans() }}</small>
                        </div>
                        @if ($loop->last && $loop->count > 5)
                            </div>
                            <button class="btn btn-sm btn-outline-turf mt-2" type="button" data-bs-toggle="collapse"
                                data-bs-target="#moreReviews" onclick="this.remove()">Show all {{ $loop->count }} reviews</button>
                        @endif
                    @empty
                        <p class="text-secondary mb-0">No reviews yet. Players can review a turf after playing there.</p>
                    @endforelse
                </div>
            </div>

            <!-- Right Column: Arena Info -->
            <div class="col-lg-5">
                <div class="card bg-dark text-light p-4 shadow-sm">
                    <img src="{{ $arena->coverUrl() }}" alt="{{ $arena->name }}" class="w-100 rounded mb-3"
                        style="height: 230px; object-fit: cover;">

                    @if ($arena->photos->isNotEmpty())
                        <div class="row g-2 mb-3">
                            @foreach ($arena->photos as $photo)
                                <div class="col-3">
                                    <img src="{{ $photo->url() }}" class="gallery-thumb" alt="{{ $arena->name }} photo"
                                        data-bs-toggle="modal" data-bs-target="#galleryModal"
                                        onclick="document.getElementById('galleryImg').src=this.src">
                                </div>
                            @endforeach
                        </div>
                    @endif

                    <!-- Social Media Icons -->
                    @php
                        $safeUrl = fn($url) => $url ? (\Illuminate\Support\Str::startsWith($url, ['http://', 'https://']) ? $url : 'https://' . $url) : null;
                    @endphp
                    <div class="d-flex justify-content-center gap-3 mb-3">
                        @if ($arena->facebook)
                            <a href="{{ $safeUrl($arena->facebook) }}" target="_blank" rel="noopener" class="social-icon text-success fs-4"><i class="bi bi-facebook"></i></a>
                        @endif
                        @if ($arena->instagram)
                            <a href="{{ $safeUrl($arena->instagram) }}" target="_blank" rel="noopener" class="social-icon text-success fs-4"><i class="bi bi-instagram"></i></a>
                        @endif
                        @if ($arena->x)
                            <a href="{{ $safeUrl($arena->x) }}" target="_blank" rel="noopener" class="social-icon text-success fs-4"><i class="bi bi-twitter-x"></i></a>
                        @endif
                        @if ($arena->whatsapp)
                            <a href="{{ $safeUrl($arena->whatsapp) }}" target="_blank" rel="noopener" class="social-icon text-success fs-4"><i class="bi bi-whatsapp"></i></a>
                        @endif
                    </div>

                    <p><strong>Location:</strong> {{ $arena->location }}
                        @if ($arena->hasCoordinates())
                            <a class="text-info small ms-1" target="_blank" rel="noopener"
                                href="https://www.google.com/maps/search/?api=1&query={{ $arena->latitude }},{{ $arena->longitude }}">Open
                                in Maps</a>
                        @endif
                    </p>
                    <p><strong>Price per Hour:</strong> KES {{ number_format($arena->price_per_hour) }}</p>
                    <p><strong>Capacity:</strong> {{ $arena->capacity }} players</p>
                    <p><strong>Open Hours:</strong> {{ substr($arena->opens_at, 0, 5) }} - {{ substr($arena->closes_at, 0, 5) }}</p>
                    <p><strong>Lights:</strong> {{ $arena->hasLights() ? 'Yes' : 'No' }}</p>
                    <p><strong>Contact:</strong> {{ $arena->phone }}</p>

                    <p class="mt-3 mb-0">{{ $arena->description }}</p>
                </div>
            </div>
        </div>
    </div>

    <!-- Gallery modal -->
    <div class="modal fade" id="galleryModal" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered modal-lg">
            <div class="modal-content bg-dark">
                <div class="modal-body p-1 text-end">
                    <button type="button" class="btn-close btn-close-white m-2" data-bs-dismiss="modal" aria-label="Close"></button>
                    <img id="galleryImg" src="" class="w-100 rounded" alt="Turf photo">
                </div>
            </div>
        </div>
    </div>
@endsection

@push('scripts')
    <script>
        document.querySelectorAll('input[name="time_slot_id"]').forEach(r => r.addEventListener('change', () => {
            const btn = document.getElementById('confirmBtn');
            const summary = document.getElementById('selectionSummary');
            if (btn) {
                btn.disabled = false;
                btn.textContent = 'Confirm booking · ' + r.dataset.label;
            }
            if (summary) summary.textContent = 'Selected ' + r.dataset.label + ' · KES ' + r.dataset.price;
        }));
    </script>
@endpush
