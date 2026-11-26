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
        Schema::table('arenas', function (Blueprint $table) {
            $table->string('instagram')->nullable()->after('closes_at');
            $table->string('x')->nullable()->after('closes_at');
            $table->string('facebook')->nullable()->after('closes_at');

            $table->string('whatsapp')->nullable()->after('closes_at');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('arenas', function (Blueprint $table) {
            $table->dropColumn('instagram');
            $table->dropColumn('x');
            $table->dropColumn('facebook');
            $table->dropColumn('whatsapp');
        });
    }
};
