@extends('shared.layout')
@section('title', 'Booking ' . $booking->reference . ' | Turfz')
@section('content')
    <div class="container my-5">
        <div class="row justify-content-center">
            <div class="col-lg-6">
                <div class="card bg-dark text-light p-4 shadow-sm text-center">
                    @if ($booking->status === 'cancelled')
                        <i class="bi bi-x-circle text-danger" style="font-size: 3rem;"></i>
                        <h3 class="mt-2">Booking cancelled</h3>
                    @else
                        <i class="bi bi-check-circle-fill text-turf" style="font-size: 3rem;"></i>
                        <h3 class="mt-2 text-success">You're booked!</h3>
                    @endif

                    <p class="text-secondary mb-4">Booking reference</p>
                    <div class="stat-value mb-4" style="color:#00c896; font-size: 2rem; letter-spacing: 3px;">
                        {{ $booking->reference }}
                    </div>

                    <div class="text-start stat-card mb-4">
                        <p class="mb-2"><strong>Turf:</strong> {{ $booking->arena->name }}</p>
                        <p class="mb-2"><strong>Location:</strong> {{ $booking->arena->location }}</p>
                        <p class="mb-2"><strong>Date:</strong> {{ \Carbon\Carbon::parse($booking->date)->format('l, d M Y') }}</p>
                        <p class="mb-2"><strong>Time:</strong> {{ $booking->timeLabel() }}</p>
                        <p class="mb-0"><strong>Amount:</strong> KES {{ number_format($booking->amount) }} <small
                                class="text-secondary">(pay at the turf)</small></p>
                    </div>

                    @if ($booking->status === 'confirmed')
                        <p class="small text-secondary">A confirmation email has been sent to you and the turf owner. You
                            can cancel free of charge up to {{ config('turfz.cancellation_cutoff_hours') }} hours before
                            kick-off.</p>
                    @endif

                    <div class="d-flex gap-2 justify-content-center flex-wrap">
                        @if (Auth::user()->isPlayer())
                            <a href="{{ route('viewUserBookings') }}" class="btn btn-main">My Bookings</a>
                        @else
                            <a href="{{ route('showAdminBookings') }}" class="btn btn-main">Bookings</a>
                        @endif
                        <a href="{{ route('showOneArena', $booking->arena_id) }}" class="btn btn-outline-turf px-4">Back to
                            turf</a>
                    </div>
                </div>
            </div>
        </div>
    </div>
@endsection
