<?php

namespace App\Http\Controllers;

use App\Exceptions\BookingNotCancellableException;
use App\Exceptions\SlotUnavailableException;
use App\Models\Booking;
use App\Models\TimeSlot;
use App\Services\BookingService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

/**
 * FR-07, FR-09: thin controller; BookingService does the locking work (Figure 4.3).
 */
class BookingController extends Controller
{
    public function __construct(private BookingService $bookings)
    {
    }

    /**
     * Book one open slot. Returns HTTP 201 with a booking reference, or HTTP 409
     * with a list of alternative slots if the slot was taken in the meantime.
     */
    public function store(Request $request): RedirectResponse|JsonResponse
    {
        $data = $request->validate(['time_slot_id' => ['required', 'integer', 'exists:time_slots,id']]);

        try {
            $booking = $this->bookings->createBooking($request->user(), (int) $data['time_slot_id']);
        } catch (SlotUnavailableException $e) {
            $alternatives = $this->bookings->alternativesFor($e->slot);

            if ($request->expectsJson()) {
                return response()->json([
                    'message' => $e->getMessage(),
                    'alternatives' => $alternatives->map(fn (TimeSlot $s) => [
                        'id' => $s->id, 'arena' => $s->arena->name, 'date' => $s->date,
                        'start' => substr($s->start_time, 0, 5), 'end' => substr($s->end_time, 0, 5), 'price' => (float) $s->price,
                    ])->values(),
                ], 409);
            }

            return redirect()
                ->route('showOneArena', ['arena' => $e->slot->arena_id, 'date' => $e->slot->date])
                ->with('slot_taken', ['message' => $e->getMessage(), 'slot' => $e->slot->label()])
                ->with('alternatives', $alternatives);
        }

        if ($request->expectsJson()) {
            return response()->json([
                'reference' => $booking->reference,
                'booking_id' => $booking->id,
                'status' => $booking->status,
                'url' => route('bookings.show', $booking),
            ], 201);
        }

        return redirect()->route('bookings.show', $booking)
            ->with('success', 'Booking confirmed! A confirmation email is on its way.');
    }

    /** Booking confirmation page (Figure 5.3). */
    public function show(Request $request, Booking $booking): View
    {
        $this->authorize('view', $booking);

        return view('bookingConfirmation', ['booking' => $booking->load('arena')]);
    }

    public function viewUserBookings(Request $request): View
    {
        $validated = $request->validate([
            'approvalFilter' => ['nullable', 'in:all,upcoming,confirmed,completed,cancelled'],
            'sortSelect' => ['nullable', 'in:date_desc,date_asc'],
        ]);

        $filter = $validated['approvalFilter'] ?? 'all';
        $sort = $validated['sortSelect'] ?? 'date_desc';
        $userId = $request->user()->id;

        $query = Booking::with('arena')->where('user_id', $userId);
        if ($filter === 'upcoming') {
            $query->where('status', Booking::CONFIRMED)->where('date', '>=', today()->toDateString());
        } elseif ($filter !== 'all') {
            $query->where('status', $filter);
        }
        $direction = $sort === 'date_asc' ? 'asc' : 'desc';
        $bookings = $query->orderBy('date', $direction)->orderBy('start_time', $direction)->get();

        $all = Booking::where('user_id', $userId)->get();
        $stats = [
            'total' => $all->count(),
            'upcoming' => $all->filter(fn ($b) => $b->isActive() && $b->startsAt()->isFuture())->count(),
            'played' => $all->filter(fn ($b) => $b->hasBeenPlayed())->count(),
            'cancelled' => $all->where('status', Booking::CANCELLED)->count(),
        ];

        return view('userBookings', compact('bookings', 'filter', 'sort', 'stats'));
    }

    /** FR-09: player cancellation, up to 2 hours before kick-off. */
    public function userCancelBooking(Request $request, Booking $booking): RedirectResponse|JsonResponse
    {
        $this->authorize('cancel', $booking);

        try {
            $this->bookings->cancelBooking($booking, $request->user());
        } catch (BookingNotCancellableException $e) {
            return $request->expectsJson()
                ? response()->json(['message' => $e->getMessage()], 422)
                : back()->with('failed', $e->getMessage());
        }

        return $request->expectsJson()
            ? response()->json(['status' => 'cancelled'])
            : back()->with('success', 'Booking cancelled. The slot has been released and a confirmation email is on its way.');
    }
}
