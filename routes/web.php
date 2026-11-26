<?php

use App\Http\Controllers\ArenaController;
use App\Http\Controllers\BookingController;
use App\Http\Controllers\ChatbotController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\OwnerController;
use App\Http\Controllers\ReviewController;
use App\Http\Controllers\SlotController;
use App\Http\Controllers\WelcomeController;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| Public: discovery (FR-05, FR-06) and the chatbot (FR-13)
|--------------------------------------------------------------------------
*/
Route::get('/', [WelcomeController::class, 'show'])->name('welcome');
Route::get('/showArenas', [ArenaController::class, 'showArenas'])->name('showArenas');
Route::get('/singleArena/{arena}', [ArenaController::class, 'showOneArena'])->name('showOneArena');
Route::get('/arenas/{arena}/slots', [ArenaController::class, 'slots'])->name('arenas.slots');
Route::get('/viewBookedPeriods/{arena}', [ArenaController::class, 'viewBookedPeriods'])->name('viewBookedPeriods');

Route::post('/chatbot/message', [ChatbotController::class, 'message'])
    ->middleware('throttle:30,1')->name('chatbot.message');

/*
|--------------------------------------------------------------------------
| Signed-in and verified users (FR-01, FR-02)
|--------------------------------------------------------------------------
*/
Route::middleware(['auth:sanctum', config('jetstream.auth_session'), 'verified'])->group(function () {
    Route::get('/dashboard', [DashboardController::class, 'show'])->name('dashboard');

    // Players: booking, cancellation and reviews (FR-07 to FR-10)
    Route::middleware('role:player')->group(function () {
        Route::post('/bookings', [BookingController::class, 'store'])->middleware('throttle:20,1')->name('bookings.store');
        Route::get('/viewUserBookings', [BookingController::class, 'viewUserBookings'])->name('viewUserBookings');
        Route::post('/userCancelBooking/{booking}', [BookingController::class, 'userCancelBooking'])->name('userCancelBooking');
        Route::post('/arenas/{arena}/reviews', [ReviewController::class, 'store'])->name('reviews.store');
    });

    Route::get('/bookings/{booking}', [BookingController::class, 'show'])->name('bookings.show');

    // Turf owners: facility, slots and dashboard (FR-03, FR-04, FR-11, FR-14)
    Route::middleware('role:owner')->prefix('owner')->group(function () {
        Route::get('/dashboard', [OwnerController::class, 'showAdmin'])->name('showAdmin');
        Route::get('/arenas', [OwnerController::class, 'showAdminArenas'])->name('showAdminArenas');
        Route::get('/bookings', [OwnerController::class, 'showAdminBookings'])->name('showAdminBookings');
        Route::post('/bookings/{booking}/cancel', [OwnerController::class, 'cancelBooking'])->name('owner.bookings.cancel');
        Route::get('/customers', [OwnerController::class, 'showAdminUsers'])->name('showAdminUsers');
        Route::get('/reports', [OwnerController::class, 'showAdminReports'])->name('showAdminReports');
        Route::get('/settings', [OwnerController::class, 'showAdminSettings'])->name('showAdminSettings');

        Route::get('/arenas/create', [ArenaController::class, 'showAdd'])->name('addArena');
        Route::post('/arenas', [ArenaController::class, 'store'])->name('storeArena');
        Route::get('/arenas/{arena}/edit', [ArenaController::class, 'showEditArena'])->name('showEditArena');
        Route::post('/arenas/{arena}', [ArenaController::class, 'editArena'])->name('editArena');
        Route::post('/arenas/{arena}/delete', [ArenaController::class, 'deleteArena'])->name('deleteArena');
        Route::post('/arenas/{arena}/toggle', [ArenaController::class, 'toggleActive'])->name('arenas.toggle');
        Route::delete('/photos/{photo}', [ArenaController::class, 'deletePhoto'])->name('photos.destroy');

        Route::get('/arenas/{arena}/slots', [SlotController::class, 'index'])->name('slots.index');
        Route::post('/arenas/{arena}/slots', [SlotController::class, 'store'])->name('slots.store');
        Route::post('/arenas/{arena}/slots/generate', [SlotController::class, 'generate'])->name('slots.generate');
        Route::put('/slots/{slot}', [SlotController::class, 'update'])->name('slots.update');
        Route::post('/slots/{slot}/block', [SlotController::class, 'block'])->name('slots.block');
        Route::post('/slots/{slot}/unblock', [SlotController::class, 'unblock'])->name('slots.unblock');
        Route::delete('/slots/{slot}', [SlotController::class, 'destroy'])->name('slots.destroy');

        Route::post('/suggestions/{suggestion}/accept', [OwnerController::class, 'acceptSuggestion'])->name('suggestions.accept');
        Route::post('/suggestions/{suggestion}/dismiss', [OwnerController::class, 'dismissSuggestion'])->name('suggestions.dismiss');
        Route::post('/forecast/refresh', [OwnerController::class, 'refreshForecast'])->name('forecast.refresh');
    });

    // Old URLs from the first version of the app
    Route::redirect('/adminDashboard', '/owner/dashboard');
    Route::redirect('/addArena', '/owner/arenas/create');
});
