<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * FR-07 / NFR-03: a booking now points at exactly one time slot.
 * The unique key on time_slot_id makes a second booking of the same slot
 * impossible at database level. When a booking is cancelled its time_slot_id
 * is cleared so the slot can be booked again, while arena/date/time are kept
 * on the row for history and analytics.
 */
return new class () extends Migration {
    public function up(): void
    {
        Schema::table('bookings', function (Blueprint $table) {
            $table->foreignId('time_slot_id')->nullable()->after('user_id')
                ->constrained('time_slots')->restrictOnDelete()->cascadeOnUpdate();
            $table->string('reference', 12)->nullable()->after('id');
            $table->decimal('amount', 8, 2)->default(0)->after('end_time');
            $table->timestamp('cancelled_at')->nullable()->after('status');

            $table->unique('time_slot_id');
            $table->string('status')->default('confirmed')->change();
            $table->unique('reference');
            $table->index(['arena_id', 'date']);
            $table->index('status');
        });

        // A turf with booking history must not be deleted by accident (restrict).
        Schema::table('bookings', function (Blueprint $table) {
            $table->dropForeign(['arena_id']);
        });
        Schema::table('bookings', function (Blueprint $table) {
            $table->foreign('arena_id')->references('id')->on('arenas')->restrictOnDelete()->cascadeOnUpdate();
        });

        // Bookings are confirmed instantly now; map the older approval statuses.
        DB::table('bookings')->whereIn('status', ['pending', 'approved'])->update(['status' => 'confirmed']);
        DB::table('bookings')->where('status', 'rejected')->update(['status' => 'cancelled']);

        // Give legacy rows a reference and an amount.
        foreach (DB::table('bookings')->whereNull('reference')->get() as $row) {
            $arena = DB::table('arenas')->where('id', $row->arena_id)->first();
            $hours = max(0, (strtotime($row->end_time) - strtotime($row->start_time)) / 3600);
            DB::table('bookings')->where('id', $row->id)->update([
                'reference' => strtoupper(substr(bin2hex(random_bytes(8)), 0, 10)),
                'amount' => $arena ? round($hours * $arena->price_per_hour, 2) : 0,
            ]);
        }
    }

    public function down(): void
    {
        Schema::table('bookings', function (Blueprint $table) {
            $table->dropForeign(['arena_id']);
            $table->dropForeign(['time_slot_id']);
        });
        Schema::table('bookings', function (Blueprint $table) {
            $table->dropUnique(['time_slot_id']);
            $table->dropUnique(['reference']);
            $table->dropIndex(['arena_id', 'date']);
            $table->dropIndex(['status']);
            $table->dropColumn(['time_slot_id', 'reference', 'amount', 'cancelled_at']);
            $table->string('status')->default('pending')->change();
        });
        Schema::table('bookings', function (Blueprint $table) {
            $table->foreign('arena_id')->references('id')->on('arenas')->cascadeOnDelete()->cascadeOnUpdate();
        });
    }
};
