<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        if (Schema::hasTable('agents') && !Schema::hasColumn('agents', 'is_visible_to_players')) {
            Schema::table('agents', function (Blueprint $table) {
                $table->boolean('is_visible_to_players')->default(true)->after('is_active');
            });
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        if (Schema::hasTable('agents') && Schema::hasColumn('agents', 'is_visible_to_players')) {
            Schema::table('agents', function (Blueprint $table) {
                $table->dropColumn('is_visible_to_players');
            });
        }
    }
};

