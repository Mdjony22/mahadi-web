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
        Schema::table('push_subscriptions', function (Blueprint $table) {
            if (!Schema::hasColumn('push_subscriptions', 'admin_id')) {
                $table->unsignedBigInteger('admin_id')->nullable()->after('player_id')->index();
            }
            if (!Schema::hasColumn('push_subscriptions', 'agent_id')) {
                $table->unsignedBigInteger('agent_id')->nullable()->after('admin_id')->index();
            }
            if (!Schema::hasColumn('push_subscriptions', 'user_type')) {
                $table->string('user_type', 30)->default('player')->after('agent_id')->index();
            }
            if (!Schema::hasColumn('push_subscriptions', 'device_uuid')) {
                $table->string('device_uuid', 100)->nullable()->after('user_agent')->index();
            }
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('push_subscriptions', function (Blueprint $table) {
            $columnsToDrop = [];
            foreach (['admin_id', 'agent_id', 'user_type', 'device_uuid'] as $col) {
                if (Schema::hasColumn('push_subscriptions', $col)) {
                    $columnsToDrop[] = $col;
                }
            }
            if (!empty($columnsToDrop)) {
                $table->dropColumn($columnsToDrop);
            }
        });
    }
};
