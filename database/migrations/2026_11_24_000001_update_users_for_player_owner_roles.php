<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * FR-01 / FR-02 / DR-01: users are either a "player" or an "owner".
 * Existing rows are migrated from the earlier client/admin naming.
 */
return new class () extends Migration {
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->string('preferred_location')->nullable()->after('phone'); // area level only (DR-01)
            $table->index('role');
        });

        Schema::table('users', function (Blueprint $table) {
            $table->string('role')->default('player')->change();
        });

        DB::table('users')->where('role', 'client')->update(['role' => 'player']);
        DB::table('users')->where('role', 'admin')->update(['role' => 'owner']);
    }

    public function down(): void
    {
        DB::table('users')->where('role', 'player')->update(['role' => 'client']);
        DB::table('users')->where('role', 'owner')->update(['role' => 'admin']);

        Schema::table('users', function (Blueprint $table) {
            $table->dropIndex(['role']);
            $table->dropColumn('preferred_location');
        });

        Schema::table('users', function (Blueprint $table) {
            $table->string('role')->default('client')->change();
        });
    }
};
