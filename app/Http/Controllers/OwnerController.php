<?php

namespace App\Http\Controllers;

use App\Exceptions\BookingNotCancellableException;
use App\Models\Arena;
use App\Models\Booking;
use App\Models\Review;
use App\Models\SchedulingSuggestion;
use App\Models\TimeSlot;
use App\Services\BookingService;
use App\Services\SchedulingAssistant;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;
use Illuminate\View\View;

/**
 * Turf owner panel (FR-11, FR-14): bookings, utilisation, revenue, rating,
 * the demand heat map and scheduling suggestions.
 */
class OwnerController extends Controller
{
    /** @return array{0: Carbon, 1: Carbon, 2: string} */
    private function period(Request $request): array
    {
        $period = $request->query('period', '30');

        if ($period === 'custom' && $request->filled(['from', 'to'])) {
            $from = Carbon::parse($request->query('from'))->startOfDay();
            $to = Carbon::parse($request->query('to'))->endOfDay();
            if ($to->lt($from)) {
                [$from, $to] = [$to->copy()->startOfDay(), $from->copy()->endOfDay()];
            }

            return [$from, $to, 'custom'];
        }

        $days = in_array($period, ['7', '30', '90', '365'], true) ? (int) $period : 30;

        return [today()->subDays($days - 1), today()->endOfDay(), (string) $days];
    }

    /** @return Collection<int, Arena> */
    private function ownedArenas(Request $request): Collection
    {
        return Arena::where('user_id', $request->user()->id)->orderBy('name')->get();
    }

    /** FR-11 summary for a set of turfs and a period. */
    public function metrics(Collection $arenaIds, Carbon $from, Carbon $to): array
    {
        $range = [$from->toDateString(), $to->toDateString()];

        $bookings = Booking::whereIn('arena_id', $arenaIds)->whereBetween('date', $range)->get();
        $active = $bookings->whereIn('status', [Booking::CONFIRMED, Booking::COMPLETED]);

        $offered = TimeSlot::whereIn('arena_id', $arenaIds)->whereBetween('date', $range)
            ->whereIn('status', [TimeSlot::OPEN, TimeSlot::BOOKED])->count();
        $booked = TimeSlot::whereIn('arena_id', $arenaIds)->whereBetween('date', $range)
            ->where('status', TimeSlot::BOOKED)->count();

        $periodRating = Review::whereIn('arena_id', $arenaIds)->whereBetween('created_at', [$from, $to])->avg('rating');

        return [
            'bookings' => $active->count(),
            'cancelled' => $bookings->where('status', Booking::CANCELLED)->count(),
            'utilisation' => $offered ? round($booked / $offered * 100) : null,
            'revenue' => (float) $active->sum('amount'),
            'rating' => $periodRating !== null ? round((float) $periodRating, 1) : null,
            'rating_all_time' => ($r = Review::whereIn('arena_id', $arenaIds)->avg('rating')) !== null ? round((float) $r, 1) : null,
        ];
    }

    public function showAdmin(Request $request, SchedulingAssistant $assistant): View
    {
        [$from, $to, $period] = $this->period($request);
        $arenas = $this->ownedArenas($request);
        $ids = $arenas->pluck('id');

        $selected = $arenas->firstWhere('id', (int) $request->query('arena')) ?? $arenas->first();
        $heatmap = $selected ? $assistant->nextSevenDays($selected) : [];

        $suggestions = SchedulingSuggestion::with('arena')->whereIn('arena_id', $ids)
            ->where('status', 'pending')->orderByDesc('occupancy')->get();

        $upcoming = Booking::with(['arena', 'user'])->whereIn('arena_id', $ids)
            ->where('status', Booking::CONFIRMED)->where('date', '>=', today()->toDateString())
            ->orderBy('date')->orderBy('start_time')->limit(8)->get();

        return view('admin.adminDashboard', [
            'arenas' => $arenas,
            'metrics' => $this->metrics($ids, $from, $to),
            'from' => $from, 'to' => $to, 'period' => $period,
            'selected' => $selected,
            'heatmap' => $heatmap,
            'suggestions' => $suggestions,
            'upcoming' => $upcoming,
            'bookingsCount' => Booking::whereIn('arena_id', $ids)->where('status', '!=', Booking::CANCELLED)
                ->whereDate('date', today())->count(),
        ]);
    }

    public function showAdminArenas(Request $request): View
    {
        $arenas = Arena::where('user_id', $request->user()->id)
            ->withCount(['timeSlots as open_slots_count' => fn ($q) => $q->open()->upcoming()])
            ->withCount(['bookings' => fn ($q) => $q->where('status', '!=', Booking::CANCELLED)])
            ->withAvg('reviews', 'rating')->latest()->get();

        return view('admin.adminArenas', compact('arenas'));
    }

    public function showAdminBookings(Request $request): View
    {
        $data = $request->validate([
            'status' => ['nullable', 'in:all,upcoming,confirmed,completed,cancelled'],
            'arena' => ['nullable', 'integer'],
            'date' => ['nullable', 'date_format:Y-m-d'],
        ]);
        $arenas = $this->ownedArenas($request);
        $status = $data['status'] ?? 'upcoming';

        $query = Booking::with(['arena', 'user'])->whereIn('arena_id', $arenas->pluck('id'));
        if (! empty($data['arena'])) {
            $query->where('arena_id', $data['arena']);
        }
        if (! empty($data['date'])) {
            $query->where('date', $data['date']);
        }
        match ($status) {
            'upcoming' => $query->where('status', Booking::CONFIRMED)->where('date', '>=', today()->toDateString())
                ->orderBy('date')->orderBy('start_time'),
            'all' => $query->orderByDesc('date')->orderByDesc('start_time'),
            default => $query->where('status', $status)->orderByDesc('date')->orderByDesc('start_time'),
        };

        $bookings = $query->paginate(20)->withQueryString();

        return view('admin.adminBookings', compact('bookings', 'arenas', 'status'));
    }

    public function cancelBooking(Request $request, Booking $booking, BookingService $service): RedirectResponse
    {
        $this->authorize('cancel', $booking);

        try {
            $service->cancelBooking($booking, $request->user());
        } catch (BookingNotCancellableException $e) {
            return back()->with('failed', $e->getMessage());
        }

        return back()->with('success', 'Booking cancelled. The player has been emailed and the slot is open again.');
    }

    /** Players who have booked the owner's turfs. */
    public function showAdminUsers(Request $request): View
    {
        $ids = $this->ownedArenas($request)->pluck('id');

        $customers = Booking::with('user')->whereIn('arena_id', $ids)->whereNotNull('user_id')->get()
            ->groupBy('user_id')
            ->map(fn (Collection $rows) => (object) [
                'user' => $rows->first()->user,
                'bookings' => $rows->whereIn('status', [Booking::CONFIRMED, Booking::COMPLETED])->count(),
                'cancelled' => $rows->where('status', Booking::CANCELLED)->count(),
                'spent' => $rows->whereIn('status', [Booking::CONFIRMED, Booking::COMPLETED])->sum('amount'),
                'last' => $rows->max('date'),
            ])
            ->sortByDesc('bookings')->values();

        return view('admin.adminUsers', compact('customers'));
    }

    public function showAdminReports(Request $request): View
    {
        [$from, $to, $period] = $this->period($request->merge(['period' => $request->query('period', '365')]));
        $arenas = $this->ownedArenas($request);
        $ids = $arenas->pluck('id');

        $bookings = Booking::with('arena')->whereIn('arena_id', $ids)
            ->whereBetween('date', [$from->toDateString(), $to->toDateString()])->get();
        $active = $bookings->whereIn('status', [Booking::CONFIRMED, Booking::COMPLETED]);

        $months = collect(range(5, 0))->mapWithKeys(fn ($i) => [now()->startOfMonth()->subMonths($i)->format('Y-m') => 0.0])->all();
        foreach ($active as $b) {
            $key = substr($b->date, 0, 7);
            if (array_key_exists($key, $months)) {
                $months[$key] += (float) $b->amount;
            }
        }

        $byArena = $active->groupBy('arena_id')->map(fn ($rows) => (object) [
            'name' => $rows->first()->arena->name,
            'bookings' => $rows->count(),
            'revenue' => $rows->sum('amount'),
        ])->sortByDesc('bookings')->values();

        $byWeekday = $active->groupBy(fn ($b) => Carbon::parse($b->date)->dayOfWeek)->map->count();
        $byHour = $active->groupBy(fn ($b) => (int) substr($b->start_time, 0, 2))->map->count();

        return view('admin.adminReports', [
            'metrics' => $this->metrics($ids, $from, $to),
            'from' => $from, 'to' => $to, 'period' => $period,
            'months' => $months,
            'byArena' => $byArena,
            'peakDay' => $byWeekday->isNotEmpty() ? SchedulingAssistant::DAYS[$byWeekday->sortDesc()->keys()->first()] : null,
            'peakHour' => $byHour->isNotEmpty() ? sprintf('%02d:00', $byHour->sortDesc()->keys()->first()) : null,
            'cancellationRate' => $bookings->count() ? round($bookings->where('status', Booking::CANCELLED)->count() / $bookings->count() * 100) : null,
        ]);
    }

    public function showAdminSettings(Request $request): View
    {
        return view('admin.adminSettings', ['user' => $request->user(), 'arenas' => $this->ownedArenas($request)]);
    }

    /* ----------------------------------------------- FR-14 / NFR-08 actions */

    public function acceptSuggestion(SchedulingSuggestion $suggestion, SchedulingAssistant $assistant): RedirectResponse
    {
        $this->authorize('update', $suggestion->arena);
        abort_unless($suggestion->status === 'pending', 404);

        return back()->with('success', $assistant->accept($suggestion));
    }

    public function dismissSuggestion(SchedulingSuggestion $suggestion): RedirectResponse
    {
        $this->authorize('update', $suggestion->arena);
        $suggestion->update(['status' => 'dismissed', 'acted_at' => now()]);

        return back()->with('success', 'Suggestion dismissed.');
    }

    /** Lets an owner refresh the forecast without waiting for the nightly job. */
    public function refreshForecast(Request $request, SchedulingAssistant $assistant): RedirectResponse
    {
        foreach ($this->ownedArenas($request) as $arena) {
            $assistant->refresh($arena);
        }

        return back()->with('success', 'Demand forecast updated from your latest bookings.');
    }
}
