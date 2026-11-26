<?php

namespace App\Http\Controllers;

use App\Models\Arena;
use App\Models\Review;
use App\Services\BookingService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

/**
 * FR-10: a player who has completed a booking may rate the turf 1–5 stars and
 * leave a comment, once per turf.
 */
class ReviewController extends Controller
{
    public function store(Request $request, Arena $arena, BookingService $bookings): RedirectResponse
    {
        $data = $request->validate([
            'rating' => ['required', 'integer', 'between:1,5'],
            'comment' => ['nullable', 'string', 'max:1000'],
        ]);
        $user = $request->user();

        if (! $bookings->hasCompletedBookingAt($user, $arena)) {
            return back()->with('failed', 'You can review a turf after you have played there.');
        }
        if (Review::where('user_id', $user->id)->where('arena_id', $arena->id)->exists()) {
            return back()->with('failed', 'You have already reviewed this turf.');
        }

        Review::create(['user_id' => $user->id, 'arena_id' => $arena->id] + $data);

        return back()->with('success', 'Thanks for your review!');
    }
}
