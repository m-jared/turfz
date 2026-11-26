<?php

use App\Http\Controllers\ArenaController;
use App\Http\Controllers\BookingController;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;

/*
| RESTful endpoints of the application layer (Section 3.4.5). Authenticated
| calls use Sanctum tokens created on the profile page.
*/

Route::get('/arenas', [ArenaController::class, 'showArenas'])->name('api.arenas.index');
Route::get('/arenas/{arena}/slots', [ArenaController::class, 'slots'])->name('api.arenas.slots');

Route::middleware('auth:sanctum')->group(function () {
    Route::get('/user', fn (Request $request) => $request->user());
    // 201 with a booking reference, or 409 with alternative slots.
    Route::post('/bookings', [BookingController::class, 'store'])->middleware(['role:player', 'throttle:20,1'])->name('api.bookings.store');
});
