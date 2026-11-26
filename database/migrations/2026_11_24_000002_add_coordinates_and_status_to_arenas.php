<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * FR-03 / IR-04: map coordinates for Haversine distance search.
 * is_active lets an owner hide a turf that has booking history (it cannot be deleted).
 */
return new class () extends Migration {
    public function up(): void
    {
        Schema::table('arenas', function (Blueprint $table) {
            $table->decimal('latitude', 10, 7)->nullable()->after('location');
            $table->decimal('longitude', 10, 7)->nullable()->after('latitude');
            $table->boolean('is_active')->default(true)->after('main_image');
            $table->index(['latitude', 'longitude']);
            $table->index('price_per_hour');
        });

        // One owner may list several turfs with the same contact email.
        Schema::table('arenas', function (Blueprint $table) {
            $table->dropUnique(['email']);
        });
    }

    public function down(): void
    {
        Schema::table('arenas', function (Blueprint $table) {
            $table->dropIndex(['latitude', 'longitude']);
            $table->dropIndex(['price_per_hour']);
            $table->dropColumn(['latitude', 'longitude', 'is_active']);
            $table->unique('email');
        });
    }
};
