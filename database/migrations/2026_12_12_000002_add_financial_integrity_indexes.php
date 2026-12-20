<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Schema;

/**
 * Audit 2026-12-12: defence-in-depth constraints and sweeper indexes. Additive only: no data is changed or deleted.
 * A unique index is only created when the existing data has no duplicates; otherwise it is skipped with a warning
 * (resolve the listed duplicates manually, then re-run: the migration is idempotent).
 */
return new class extends Migration
{
    public function up(): void
    {
        // Reconcile sweeper: WHERE type = ? AND status IN (...) ORDER BY last_checked_at
        if (Schema::hasTable('gateway_transactions') && !Schema::hasIndex('gateway_transactions', 'gw_tx_type_status_checked_idx')) {
            Schema::table('gateway_transactions', function (Blueprint $table) {
                $table->index(['type', 'status', 'last_checked_at'], 'gw_tx_type_status_checked_idx');
            });
        }

        // One claim per player per voucher (code already checks this under a row lock; this makes it a DB guarantee)
        $this->uniqueIfClean('voucher_claims', ['voucher_id', 'player_id'], 'voucher_claims_voucher_player_unique');

        // Re-attempt the deposit transaction-id unique index that 2026_12_03_000001 skips when duplicates exist
        $this->uniqueIfClean('deposit_requests', ['transaction_id'], 'deposit_requests_transaction_id_unique');
    }

    private function uniqueIfClean(string $table, array $columns, string $index): void
    {
        if (!Schema::hasTable($table) || Schema::hasIndex($table, $index)) {
            return;
        }
        foreach ($columns as $c) {
            if (!Schema::hasColumn($table, $c)) {
                return;
            }
        }
        // Another unique index on exactly these columns may already exist under a different name
        foreach (Schema::getIndexes($table) as $existing) {
            if (($existing['unique'] ?? false) && array_values($existing['columns'] ?? []) === array_values($columns)) {
                return;
            }
        }

        $q = DB::table($table)->select($columns)->selectRaw('COUNT(*) as total');
        foreach ($columns as $c) {
            $q->whereNotNull($c);
        }
        $dupes = $q->groupBy($columns)->havingRaw('COUNT(*) > 1')->limit(20)->get();
        if ($dupes->isNotEmpty()) {
            Log::warning("Unique index {$index} on {$table} NOT created: duplicates exist. Resolve them and re-run migrations.", [
                'sample' => $dupes->map(fn ($r) => (array) $r)->all(),
            ]);
            return;
        }

        Schema::table($table, function (Blueprint $t) use ($columns, $index) {
            $t->unique($columns, $index);
        });
    }

    public function down(): void
    {
        foreach ([
            ['gateway_transactions', 'gw_tx_type_status_checked_idx', false],
            ['voucher_claims', 'voucher_claims_voucher_player_unique', true],
        ] as [$table, $index, $unique]) {
            if (Schema::hasTable($table) && Schema::hasIndex($table, $index)) {
                Schema::table($table, function (Blueprint $t) use ($index, $unique) {
                    $unique ? $t->dropUnique($index) : $t->dropIndex($index);
                });
            }
        }
        // deposit_requests_transaction_id_unique is owned by 2026_12_03_000001 and intentionally left in place.
    }
};
