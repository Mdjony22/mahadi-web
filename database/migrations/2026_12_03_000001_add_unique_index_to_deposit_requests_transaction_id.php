<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Schema;

/**
 * Enforce one deposit request per mobile-banking transaction ID at the database level.
 * The validator already checks `unique:deposit_requests,transaction_id`, but two concurrent
 * submissions could both pass it. Non-destructive: if duplicates already exist, the index is
 * NOT created and the duplicates are logged for manual review.
 */
return new class extends Migration
{
    private const INDEX = 'deposit_requests_transaction_id_unique';

    public function up(): void
    {
        if (!Schema::hasTable('deposit_requests') || !Schema::hasColumn('deposit_requests', 'transaction_id')) {
            return;
        }

        $duplicates = DB::table('deposit_requests')
            ->select('transaction_id', DB::raw('COUNT(*) as total'))
            ->whereNotNull('transaction_id')
            ->groupBy('transaction_id')
            ->having('total', '>', 1)
            ->limit(50)
            ->get();

        if ($duplicates->isNotEmpty()) {
            Log::warning('Unique index on deposit_requests.transaction_id NOT created: duplicate transaction IDs exist. Resolve them, then roll back and re-run this migration.', [
                'duplicates' => $duplicates->pluck('total', 'transaction_id')->all(),
            ]);
            // Skip (do not block the deploy). After resolving duplicates, roll back and re-run this migration.
            return;
        }

        Schema::table('deposit_requests', function (Blueprint $table) {
            $table->unique('transaction_id', self::INDEX);
        });
    }

    public function down(): void
    {
        if (Schema::hasTable('deposit_requests') && Schema::hasIndex('deposit_requests', self::INDEX)) {
            Schema::table('deposit_requests', function (Blueprint $table) {
                $table->dropUnique(self::INDEX);
            });
        }
    }
};
