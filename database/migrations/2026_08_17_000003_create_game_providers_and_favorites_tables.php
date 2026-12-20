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
        // 1. Add display_mode to game_categories if not exists
        if (Schema::hasTable('game_categories') && !Schema::hasColumn('game_categories', 'display_mode')) {
            Schema::table('game_categories', function (Blueprint $table) {
                $table->string('display_mode')->default('games')->after('sort_order'); // 'games' or 'providers'
            });
        }

        // 2. Create game_providers table
        if (!Schema::hasTable('game_providers')) {
            Schema::create('game_providers', function (Blueprint $table) {
                $table->id();
                $table->string('brand_id')->unique();
                $table->string('name');
                $table->string('logo')->nullable();
                $table->integer('game_count')->default(0);
                $table->boolean('currency_supported')->default(true);
                $table->unsignedBigInteger('game_category_id')->nullable();
                $table->boolean('is_active')->default(true);
                $table->integer('sort_order')->default(0);
                $table->timestamps();

                $table->index('brand_id');
                $table->index('game_category_id');
            });
        }

        // 3. Create player_game_favorites table
        if (!Schema::hasTable('player_game_favorites')) {
            Schema::create('player_game_favorites', function (Blueprint $table) {
                $table->id();
                $table->unsignedBigInteger('user_id');
                $table->unsignedBigInteger('game_id');
                $table->timestamps();

                $table->unique(['user_id', 'game_id']);
                $table->index('user_id');
                $table->index('game_id');
            });
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('player_game_favorites');
        Schema::dropIfExists('game_providers');

        if (Schema::hasTable('game_categories') && Schema::hasColumn('game_categories', 'display_mode')) {
            Schema::table('game_categories', function (Blueprint $table) {
                $table->dropColumn('display_mode');
            });
        }
    }
};
