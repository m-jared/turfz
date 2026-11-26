<?php

namespace App\Http\Controllers;

use App\Models\Arena;
use App\Models\Booking;
use App\Services\RecommendationEngine;
use Illuminate\Http\Request;
use Illuminate\View\View;

class DashboardController extends Controller
{
    public function show(Request $request, RecommendationEngine $recommender): View
    {
        $user = $request->user();

        $arenas = Arena::active()->withAvg('reviews', 'rating')
            ->withCount(['bookings' => fn ($q) => $q->where('status', '!=', Booking::CANCELLED)])
            ->orderByDesc('bookings_count')->limit(3)->get();

        // FR-12: up to five personalised turfs for each logged-in player.
        $recommended = $user->isPlayer() ? $recommender->forUser($user) : collect();

        $nextBooking = $user->isPlayer()
            ? Booking::with('arena')->where('user_id', $user->id)->where('status', Booking::CONFIRMED)
                ->where('date', '>=', today()->toDateString())->orderBy('date')->orderBy('start_time')->get()
                ->first(fn ($b) => $b->startsAt()->isFuture())
            : null;

        return view('dashboard', compact('arenas', 'recommended', 'nextBooking'));
    }
}
