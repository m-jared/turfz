@extends('shared.layout')
@section('content')
    <!-- Hero -->
    <section class="hero" style="padding: 70px 0;">
        <div class="container">
            <h1>Explore Arenas</h1>
            <p>Find the perfect place to play, compete, or train.</p>
            <div class="mt-4 mx-auto" style="max-width: 1000px;">
                @include('shared.search-bar', ['filters' => $filters])
            </div>
        </div>
    </section>

    {{-- FR-12: the recommendation row sits above the ordinary results (Figure 4.10) --}}
    @if ($recommended->isNotEmpty() && ($arenas->currentPage() === 1))
        <section class="pt-5">
            <div class="container">
                <h2 class="section-title mb-4">Recommended for you</h2>
                <div class="row g-4 flex-nowrap overflow-auto pb-2">
                    @foreach ($recommended as $arena)
                        <div class="col-10 col-md-5 col-lg-4">
                            @include('shared.arena-card', [
                                'arena' => $arena,
                                'badge' => $arena->recommendation_source === 'collaborative' ? 'For you' : 'Popular',
                                'date' => $filters['date'] ?? null,
                            ])
                        </div>
                    @endforeach
                </div>
            </div>
        </section>
    @endif

    <!-- Arenas -->
    <section class="py-5">
        <div class="container">
            <div class="d-flex flex-wrap justify-content-between align-items-end gap-2 mb-4">
                <div>
                    <h2 class="section-title mb-1">Available Arenas</h2>
                    <small class="text-secondary">
                        {{ $arenas->total() }} result{{ $arenas->total() === 1 ? '' : 's' }}
                        @if ($originLabel)
                            · distances from {{ $originLabel }}
                        @endif
                        @if (!empty($filters['date']))
                            · with open slots on {{ \Carbon\Carbon::parse($filters['date'])->format('D d M') }}{{ !empty($filters['time']) ? ' at ' . $filters['time'] : '' }}
                        @endif
                        @if (!empty($filters['q']))
                            · matching “{{ $filters['q'] }}”
                        @endif
                    </small>
                </div>
                <form method="GET" class="d-flex align-items-center gap-2">
                    @foreach (request()->except(['sort', 'page']) as $key => $value)
                        <input type="hidden" name="{{ $key }}" value="{{ $value }}">
                    @endforeach
                    <label for="sort" class="small text-secondary">Sort</label>
                    <select name="sort" id="sort" class="form-select form-select-sm bg-dark text-light border-secondary"
                        onchange="this.form.submit()">
                        @php $currentSort = $filters['sort'] ?? ($originLabel ? 'distance' : 'rating'); @endphp
                        <option value="distance" @selected($currentSort === 'distance')>Nearest</option>
                        <option value="price" @selected($currentSort === 'price')>Lowest price</option>
                        <option value="rating" @selected($currentSort === 'rating')>Top rated</option>
                    </select>
                </form>
            </div>

            <div class="row g-4">
                @forelse ($arenas as $arena)
                    <div class="col-md-6 col-lg-4">
                        @include('shared.arena-card', ['arena' => $arena, 'date' => $filters['date'] ?? null])
                    </div>
                @empty
                    <div class="col-12">
                        <div class="stat-card text-center">
                            <h4>No arenas match your search</h4>
                            <p class="mb-3">Try another date or time, a higher budget, or a different area.</p>
                            <a href="{{ route('showArenas') }}" class="btn btn-main">Clear filters</a>
                        </div>
                    </div>
                @endforelse
            </div>

            <!-- Pagination -->
            <div class="mt-5 d-flex justify-content-center">
                {{ $arenas->links('pagination::bootstrap-5') }}
            </div>
        </div>
    </section>
@endsection
