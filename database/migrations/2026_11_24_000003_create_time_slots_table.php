<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * FR-04 / FR-06: bookable time slots. The price is copied from the turf when the
 * slot is created so later price changes do not alter past bookings.
 */
return new class () extends Migration {
    public function up(): void
    {
        Schema::create('time_slots', function (Blueprint $table) {
            $table->id();
            $table->foreignId('arena_id')->constrained()->cascadeOnDelete()->cascadeOnUpdate();
            $table->date('date');
            $table->time('start_time');
            $table->time('end_time');
            $table->decimal('price', 8, 2);
            $table->string('status', 10)->default('open'); // open | booked | blocked
            $table->timestamps();

            // An owner cannot create two slots with the same start time (TC-06).
            $table->unique(['arena_id', 'date', 'start_time']);
            $table->index(['date', 'status']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('time_slots');
    }
};
