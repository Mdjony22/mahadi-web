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
        if (Schema::hasTable('agent_transactions')) {
            $existingIndexes = collect(Schema::getIndexes('agent_transactions'))->pluck('name')->toArray();

            Schema::table('agent_transactions', function (Blueprint $table) use ($existingIndexes) {
                if (!in_array('idx_ag_tx_agent_created', $existingIndexes)) {
                    $table->index(['agent_id', 'created_at'], 'idx_ag_tx_agent_created');
                }
                if (!in_array('idx_ag_tx_type', $existingIndexes)) {
                    $table->index('type', 'idx_ag_tx_type');
                }
            });
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        if (Schema::hasTable('agent_transactions')) {
            $existingIndexes = collect(Schema::getIndexes('agent_transactions'))->pluck('name')->toArray();

            Schema::table('agent_transactions', function (Blueprint $table) use ($existingIndexes) {
                if (in_array('idx_ag_tx_agent_created', $existingIndexes)) {
                    $table->dropIndex('idx_ag_tx_agent_created');
                }
                if (in_array('idx_ag_tx_type', $existingIndexes)) {
                    $table->dropIndex('idx_ag_tx_type');
                }
            });
        }
    }
};
