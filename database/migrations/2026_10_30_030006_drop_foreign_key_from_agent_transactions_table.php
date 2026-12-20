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
        if (\Illuminate\Support\Facades\DB::getDriverName() !== 'sqlite') {
            Schema::table('agent_transactions', function (Blueprint $table) {
                $table->dropForeign('agent_transactions_agent_id_foreign');
            });
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('agent_transactions', function (Blueprint $table) {
            $table->foreign('agent_id', 'agent_transactions_agent_id_foreign')
                ->references('id')
                ->on('agent_profiles')
                ->cascadeOnDelete();
        });
    }
};
