<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class () extends Migration {
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::create('arenas', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnUpdate()->cascadeOnDelete(); // owner
            $table->string('name');
            $table->string('phone');
            $table->string('email')->unique();
            $table->text('description')->nullable();
            $table->string('location');
            $table->integer('capacity')->nullable();
            $table->decimal('price_per_hour', 8, 2)->default(0);
            $table->time('opens_at');
            $table->time('closes_at');
            $table->string('main_image')->nullable();
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('arenas');
    }
};
