{{-- Turf card in the original style, with rating and distance added. --}}
@php
    $rating = isset($arena->reviews_avg_rating) ? round((float) $arena->reviews_avg_rating, 1) : null;
@endphp
<div class="arena-card h-100 d-flex flex-column">
    <div class="card-img-wrap">
        <img src="{{ $arena->coverUrl() }}" class="img-fluid w-100" style="height: 220px; object-fit: cover;"
            alt="{{ $arena->name }}" loading="lazy">
        @if (!empty($badge))
            <span class="badge badge-turf">{{ $badge }}</span>
        @endif
    </div>

    <div class="p-3 d-flex flex-column flex-grow-1">
        <div class="d-flex justify-content-between align-items-start gap-2">
            <h4 class="text-white mb-1">{{ $arena->name }}</h4>
            @if ($rating)
                <span class="stars small text-nowrap" title="{{ $rating }} out of 5">★ {{ $rating }}</span>
            @endif
        </div>

        <p class="text-white mb-1">
            <i class="bi bi-geo-alt-fill"></i> {{ $arena->location }}
            @if (isset($arena->distance_km) && $arena->distance_km !== null)
                <span class="badge badge-turf ms-1">{{ $arena->distance_km }} km</span>
            @endif
        </p>
        <p class="text-white mb-1">
            <i class="bi bi-lightbulb"></i> Lights: {{ $arena->hasLights() ? 'Yes' : 'No' }}
            &nbsp;·&nbsp; <i class="bi bi-clock"></i> {{ substr($arena->opens_at, 0, 5) }}–{{ substr($arena->closes_at, 0, 5) }}
        </p>

        <p class="text-success fw-bold mb-2">
            KES {{ number_format($arena->price_per_hour) }} / hour
        </p>

        <p style="font-size: 0.9rem;" class="flex-grow-1">
            {{ \Illuminate\Support\Str::limit($arena->description, 110) }}
        </p>

        <a href="{{ route('showOneArena', array_filter(['arena' => $arena->id, 'date' => $date ?? null])) }}"
            class="btn btn-main w-100 mt-2">
            View Arena / Book
        </a>
    </div>
</div>
