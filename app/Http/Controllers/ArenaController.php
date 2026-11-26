<?php

namespace App\Http\Controllers;

use App\Http\Requests\ArenaRequest;
use App\Models\Arena;
use App\Models\Booking;
use App\Models\Photo;
use App\Services\ArenaSearch;
use App\Services\BookingService;
use App\Services\RecommendationEngine;
use App\Services\SlotGenerator;
use App\Support\Phone;
use App\Support\PhotoUploader;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Storage;
use Illuminate\View\View;

/**
 * Discovery (FR-05, FR-06) and turf management (FR-03).
 */
class ArenaController extends Controller
{
    public function __construct(private ArenaSearch $search)
    {
    }

    /** FR-05: search turfs by location, date, time and maximum price. */
    public function showArenas(Request $request, RecommendationEngine $recommender): View|JsonResponse
    {
        $filters = $request->validate([
            'search' => ['nullable', 'string', 'max:255'],
            'q' => ['nullable', 'string', 'max:255'],
            'area' => ['nullable', 'string', 'max:60'],
            'lat' => ['nullable', 'numeric', 'between:-90,90'],
            'lng' => ['nullable', 'numeric', 'between:-180,180'],
            'date' => ['nullable', 'date_format:Y-m-d', 'after_or_equal:today'],
            'time' => ['nullable', 'date_format:H:i'],
            'max_price' => ['nullable', 'integer', 'min:0', 'max:1000000'],
            'sort' => ['nullable', 'in:distance,price,rating'],
        ]);
        $filters['q'] = $filters['q'] ?? $filters['search'] ?? null; // navbar search box

        $result = $this->search->search($filters, $request->user(), 9, (int) $request->query('page', 1));

        if ($request->expectsJson()) {
            return response()->json([
                'data' => $result['results']->getCollection()->map(fn (Arena $a) => [
                    'id' => $a->id, 'name' => $a->name, 'location' => $a->location,
                    'price_per_hour' => (float) $a->price_per_hour, 'distance_km' => $a->distance_km,
                    'rating' => $a->reviews_avg_rating ? round((float) $a->reviews_avg_rating, 1) : null,
                    'url' => route('showOneArena', $a->id),
                ]),
                'meta' => ['total' => $result['results']->total(), 'origin' => $result['originLabel']],
            ]);
        }

        $user = $request->user();
        $recommended = $user?->isPlayer() ? $recommender->forUser($user) : collect();

        return view('showArenas', [
            'arenas' => $result['results'],
            'originLabel' => $result['originLabel'],
            'filters' => $filters,
            'recommended' => $recommended,
            'areas' => array_keys(config('turfz.areas')),
        ]);
    }

    /** FR-06: turf details and its real-time slot calendar. */
    public function showOneArena(Request $request, Arena $arena, BookingService $bookings): View
    {
        abort_unless($arena->is_active || $request->user()?->can('update', $arena), 404);

        $date = $request->query('date');
        if (! $date || ! strtotime($date) || Carbon::parse($date)->lt(today())) {
            $date = today()->toDateString();
        }
        $date = Carbon::parse($date)->toDateString();

        $arena->loadAvg('reviews', 'rating')->loadCount('reviews')->load(['photos', 'reviews.user']);
        $slots = $this->search->slotsFor($arena, $date);

        // Days in the next two weeks that still have open slots (for the date strip).
        $openDays = $arena->timeSlots()->open()->upcoming()
            ->whereBetween('date', [today()->toDateString(), today()->addDays(13)->toDateString()])
            ->selectRaw('date, count(*) as c')->groupBy('date')->pluck('c', 'date');

        $user = $request->user();
        $canReview = $user?->isPlayer()
            && ! $arena->reviews->contains('user_id', $user->id)
            && $bookings->hasCompletedBookingAt($user, $arena);

        return view('singleArena', [
            'arena' => $arena,
            'arenaId' => $arena->id,
            'date' => $date,
            'slots' => $slots,
            'openDays' => $openDays,
            'canReview' => $canReview,
            'alternatives' => session('alternatives', collect()),
        ]);
    }

    /** JSON slot calendar for one date (used by the chatbot actions and API clients). */
    public function slots(Request $request, Arena $arena): JsonResponse
    {
        $data = $request->validate(['date' => ['required', 'date_format:Y-m-d']]);

        return response()->json([
            'arena_id' => $arena->id,
            'date' => $data['date'],
            'slots' => $this->search->slotsFor($arena, $data['date'])->map(fn ($s) => [
                'id' => $s->id,
                'start' => substr($s->start_time, 0, 5),
                'end' => substr($s->end_time, 0, 5),
                'price' => (float) $s->price,
                'status' => $s->status,
                'available' => $s->isBookable(),
            ])->values(),
        ]);
    }

    /** Legacy URL: the booked-periods table is now part of the turf calendar. */
    public function viewBookedPeriods(Request $request, Arena $arena): RedirectResponse
    {
        return redirect()->route('showOneArena', ['arena' => $arena->id, 'date' => $request->query('date')]);
    }

    /* ---------------------------------------------------------- owner: FR-03 */

    public function showAdd(): View
    {
        $this->authorize('create', Arena::class);

        return view('addArena', ['areas' => config('turfz.areas')]);
    }

    public function store(ArenaRequest $request, SlotGenerator $generator, PhotoUploader $uploader): RedirectResponse
    {
        $this->authorize('create', Arena::class);
        $data = $request->validated();

        try {
            $arena = DB::transaction(function () use ($request, $data, $uploader) {
                $arena = Arena::create($this->fields($data) + [
                    'user_id' => $request->user()->id,
                    'main_image' => $uploader->store($request->file('image')),
                ]);

                foreach ($request->file('photos', []) as $file) {
                    $arena->photos()->create(['image_path' => $uploader->store($file)]);
                }

                return $arena;
            });
        } catch (\Throwable $e) {
            Log::error('Arena store failed: '.$e->getMessage());

            return back()->withInput()->with('failed', 'Turf not added, please try again.');
        }

        // Give the owner bookable slots straight away: one-hour slots for the next four weeks.
        $created = $request->boolean('generate_slots', true)
            ? $generator->generate($arena, today(), today()->addWeeks(config('turfz.slot_generation_weeks')), config('turfz.slot_minutes'))
            : 0;

        return redirect()->route('slots.index', $arena)
            ->with('success', "{$arena->name} has been listed".($created ? " with {$created} one-hour slots for the next four weeks." : '.'));
    }

    public function showEditArena(Arena $arena): View
    {
        $this->authorize('update', $arena);
        $arena->load('photos');

        return view('admin.editArenas', ['arena' => $arena, 'areas' => config('turfz.areas')]);
    }

    public function editArena(ArenaRequest $request, Arena $arena, PhotoUploader $uploader): RedirectResponse
    {
        $this->authorize('update', $arena);
        $data = $request->validated();

        try {
            DB::transaction(function () use ($request, $arena, $data, $uploader) {
                $arena->fill($this->fields($data));

                if ($request->hasFile('image')) {
                    $old = $arena->main_image;
                    $arena->main_image = $uploader->store($request->file('image'));
                    if ($old) {
                        Storage::disk('public')->delete($old);
                    }
                }
                $arena->save();

                foreach ($request->file('photos', []) as $file) {
                    $arena->photos()->create(['image_path' => $uploader->store($file)]);
                }
            });
        } catch (\Throwable $e) {
            Log::error('Arena edit failed: '.$e->getMessage());

            return back()->withInput()->with('failed', 'Turf not updated, please try again.');
        }

        return redirect()->route('showAdminArenas')->with('success', 'Turf updated successfully.');
    }

    public function deleteArena(Arena $arena): RedirectResponse
    {
        $this->authorize('delete', $arena);

        // Bookings use a restrict rule: a turf with history cannot be deleted by accident.
        if (Booking::where('arena_id', $arena->id)->exists()) {
            return back()->with('failed', "{$arena->name} has booking history, so it can't be deleted. Hide it from search instead.");
        }

        $paths = $arena->photos()->pluck('image_path')->push($arena->main_image)->filter();
        $arena->delete();
        Storage::disk('public')->delete($paths->all());

        return redirect()->route('showAdminArenas')->with('success', 'Turf deleted.');
    }

    public function toggleActive(Arena $arena): RedirectResponse
    {
        $this->authorize('update', $arena);
        $arena->update(['is_active' => ! $arena->is_active]);

        return back()->with('success', $arena->is_active ? "{$arena->name} is visible in search again." : "{$arena->name} is now hidden from search.");
    }

    public function deletePhoto(Photo $photo): RedirectResponse
    {
        $this->authorize('update', $photo->arena);
        Storage::disk('public')->delete($photo->image_path);
        $photo->delete();

        return back()->with('success', 'Photo removed.');
    }

    /** @return array<string, mixed> */
    private function fields(array $data): array
    {
        return [
            'name' => $data['name'],
            'capacity' => $data['capacity'],
            'phone' => Phone::normalize($data['phone']),
            'email' => $data['email'],
            'location' => $data['location'],
            'latitude' => $data['latitude'],
            'longitude' => $data['longitude'],
            'price_per_hour' => $data['price_per_hour'],
            'description' => $data['description'] ?? null,
            'headlights' => $data['lights'],
            'opens_at' => $data['opens_at'],
            'closes_at' => $data['closes_at'],
            'whatsapp' => $data['whatsapp'] ?? null,
            'instagram' => $data['instagram'] ?? null,
            'facebook' => $data['facebook'] ?? null,
            'x' => $data['x_link'] ?? null,
        ];
    }
}
