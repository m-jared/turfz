<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Tables written by the AI and Intelligence Module (Section 4.4.5).
 */
return new class () extends Migration {
    public function up(): void
    {
        // FR-12: nightly output of the recommendation engine.
        Schema::create('recommendations', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->foreignId('arena_id')->constrained()->cascadeOnDelete();
            $table->decimal('score', 10, 6);
            $table->string('source', 20); // collaborative | popular
            $table->unsignedTinyInteger('rank');
            $table->timestamps();
            $table->unique(['user_id', 'arena_id']);
        });

        // FR-14: weekday x hour demand profile per turf.
        Schema::create('demand_forecasts', function (Blueprint $table) {
            $table->id();
            $table->foreignId('arena_id')->constrained()->cascadeOnDelete();
            $table->unsignedTinyInteger('weekday'); // 0 = Sunday … 6 = Saturday (Carbon dayOfWeek)
            $table->unsignedTinyInteger('hour');    // 0–23
            $table->decimal('occupancy', 5, 4);     // smoothed forecast 0–1
            $table->unsignedSmallInteger('weeks_observed')->default(0);
            $table->timestamps();
            $table->unique(['arena_id', 'weekday', 'hour']);
        });

        // FR-14 / NFR-08: advice only – nothing changes until the owner accepts.
        Schema::create('scheduling_suggestions', function (Blueprint $table) {
            $table->id();
            $table->foreignId('arena_id')->constrained()->cascadeOnDelete();
            $table->string('type', 20); // open_extra_slot | shorten_hours
            $table->unsignedTinyInteger('weekday');
            $table->unsignedTinyInteger('hour');
            $table->decimal('occupancy', 5, 4);
            $table->string('message');
            $table->string('status', 10)->default('pending'); // pending | accepted | dismissed
            $table->timestamp('acted_at')->nullable();
            $table->timestamps();
            $table->index(['arena_id', 'status']);
        });

        // FR-13: every chatbot exchange is logged for retraining (no personal details in text fields).
        Schema::create('chatbot_interactions', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
            $table->text('message');
            $table->string('intent', 30);
            $table->decimal('confidence', 5, 4)->nullable();
            $table->string('source', 20); // classifier | keyword
            $table->boolean('answered')->default(true);
            $table->text('response');
            $table->timestamps();
            $table->index('intent');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('chatbot_interactions');
        Schema::dropIfExists('scheduling_suggestions');
        Schema::dropIfExists('demand_forecasts');
        Schema::dropIfExists('recommendations');
    }
};
