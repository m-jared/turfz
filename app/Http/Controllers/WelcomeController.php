<?php

namespace App\Http\Controllers;

use App\Models\Arena;
use App\Models\Booking;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;

class WelcomeController extends Controller
{
    public function show(): View|RedirectResponse
    {
        if (Auth::check()) {
            return redirect()->route('dashboard');
        }

        $arenas = Arena::active()->withAvg('reviews', 'rating')
            ->withCount(['bookings' => fn ($q) => $q->where('status', '!=', Booking::CANCELLED)])
            ->orderByDesc('bookings_count')->limit(3)->get();

        return view('welcome', compact('arenas'));
    }
}
