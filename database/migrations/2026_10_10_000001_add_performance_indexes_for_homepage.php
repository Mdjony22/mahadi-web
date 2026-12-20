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
        Schema::table('games', function (Blueprint $table) {
            $table->index(['is_active', 'game_category_id', 'is_hot', 'sort_order'], 'idx_games_active_cat_hot_sort');
            $table->index(['is_active', 'is_hot', 'is_featured'], 'idx_games_active_hot_featured');
            $table->index(['is_active', 'is_popular', 'is_trending'], 'idx_games_active_popular_trending');
            $table->index(['is_active', 'brand_id'], 'idx_games_active_brand');
        });

        Schema::table('game_categories', function (Blueprint $table) {
            $table->index(['is_active', 'sort_order'], 'idx_categories_active_sort');
        });

        Schema::table('sliders', function (Blueprint $table) {
            $table->index(['is_active', 'sort_order'], 'idx_sliders_active_sort');
        });

        Schema::table('banners', function (Blueprint $table) {
            $table->index(['type', 'is_active', 'sort_order'], 'idx_banners_type_active_sort');
        });

        Schema::table('announcements', function (Blueprint $table) {
            $table->index(['is_active', 'id'], 'idx_announcements_active_id');
        });

        Schema::table('game_providers', function (Blueprint $table) {
            $table->index(['is_active', 'currency_supported', 'sort_order'], 'idx_providers_active_currency_sort');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('games', function (Blueprint $table) {
            $table->dropIndex('idx_games_active_cat_hot_sort');
            $table->dropIndex('idx_games_active_hot_featured');
            $table->dropIndex('idx_games_active_popular_trending');
            $table->dropIndex('idx_games_active_brand');
        });

        Schema::table('game_categories', function (Blueprint $table) {
            $table->dropIndex('idx_categories_active_sort');
        });

        Schema::table('sliders', function (Blueprint $table) {
            $table->dropIndex('idx_sliders_active_sort');
        });

        Schema::table('banners', function (Blueprint $table) {
            $table->dropIndex('idx_banners_type_active_sort');
        });

        Schema::table('announcements', function (Blueprint $table) {
            $table->dropIndex('idx_announcements_active_id');
        });

        Schema::table('game_providers', function (Blueprint $table) {
            $table->dropIndex('idx_providers_active_currency_sort');
        });
    }
};
