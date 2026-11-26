<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * FR-10: one review (1–5 stars + comment) per player per turf.
 */
return new class () extends Migration {
    public function up(): void
    {
        Schema::table('reviews', function (Blueprint $table) {
            $table->foreignId('user_id')->after('id')->constrained()->cascadeOnDelete();
            $table->foreignId('arena_id')->after('user_id')->constrained()->cascadeOnDelete();
            $table->unsignedTinyInteger('rating')->after('arena_id');
            $table->text('comment')->nullable()->after('rating');
            $table->unique(['user_id', 'arena_id']);
        });
    }

    public function down(): void
    {
        Schema::table('reviews', function (Blueprint $table) {
            $table->dropForeign(['user_id']);
            $table->dropForeign(['arena_id']);
            $table->dropUnique(['user_id', 'arena_id']);
            $table->dropColumn(['user_id', 'arena_id', 'rating', 'comment']);
        });
    }
};
