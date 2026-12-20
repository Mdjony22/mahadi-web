<?php

namespace App\Console\Commands;

use App\Models\GatewayTransaction;
use App\Services\MhPay\AutoPaymentService;
use App\Services\MhPay\MhPayConfig;
use Illuminate\Console\Command;

/**
 * Safety net for missed webhooks / closed browser tabs:
 *  - re-verifies pending deposit sessions (credit only via the verify API),
 *  - polls pending payouts and re-submits unknown-outcome payouts with the same idempotencyKey.
 * Runs regardless of the current mode so in-flight transactions always finish after a mode switch.
 */
class ReconcileGatewayPaymentsCommand extends Command
{
    protected $signature = 'mhpay:reconcile {--limit=50} {--days=30}';
    protected $description = 'Reconcile pending MHPay deposits and payouts with the gateway';

    public function handle(AutoPaymentService $service): int
    {
        if (!MhPayConfig::isConfigured()) {
            return self::SUCCESS;
        }

        $limit = max(1, min(500, (int) $this->option('limit')));
        $checked = 0;

        // Deposits: pending or manual_pending sessions from the last N days (default 30: a manual-pending payment can
        // be approved by the gateway long after 3 days and must still be credited), with back-off by age:
        // < 1 day: every minute, < 7 days: every 15 minutes, older: every hour.
        $windowDays = max(3, (int) $this->option('days'));
        $deposits = GatewayTransaction::where('type', GatewayTransaction::TYPE_DEPOSIT)
            ->whereIn('status', [GatewayTransaction::STATUS_PENDING, GatewayTransaction::STATUS_MANUAL_PENDING])
            ->whereNotNull('tracking_uuid')
            ->where('created_at', '>=', now()->subDays($windowDays))
            ->where(function ($q) {
                $q->whereNull('last_checked_at')
                    ->orWhere(fn ($r) => $r->where('created_at', '>=', now()->subDay())->where('last_checked_at', '<=', now()->subMinute()))
                    ->orWhere(fn ($r) => $r->where('created_at', '<', now()->subDay())->where('created_at', '>=', now()->subDays(7))->where('last_checked_at', '<=', now()->subMinutes(15)))
                    ->orWhere(fn ($r) => $r->where('created_at', '<', now()->subDays(7))->where('last_checked_at', '<=', now()->subHour()));
            })
            ->orderBy('last_checked_at')
            ->limit($limit)
            ->get();

        foreach ($deposits as $tx) {
            try {
                $service->syncDeposit($tx, 'reconcile');
                $checked++;
            } catch (\Throwable $e) {
                report($e);
            }
        }

        // Payouts: anything not yet final
        $payouts = GatewayTransaction::where('type', GatewayTransaction::TYPE_WITHDRAW)
            ->whereIn('status', [GatewayTransaction::STATUS_PENDING, GatewayTransaction::STATUS_SUBMITTING, GatewayTransaction::STATUS_SUBMIT_UNKNOWN])
            ->where(fn ($q) => $q->whereNull('last_checked_at')->orWhere('last_checked_at', '<=', now()->subMinute()))
            ->orderBy('last_checked_at')
            ->limit($limit)
            ->get();

        foreach ($payouts as $tx) {
            try {
                $service->syncWithdraw($tx, 'reconcile');
                $checked++;
            } catch (\Throwable $e) {
                report($e);
            }
        }

        // Pending payouts older than 7 days with no final status => flag for a human
        GatewayTransaction::where('type', GatewayTransaction::TYPE_WITHDRAW)
            ->where('status', GatewayTransaction::STATUS_PENDING)
            ->where('created_at', '<', now()->subDays(7))
            ->update(['status' => GatewayTransaction::STATUS_NEEDS_REVIEW, 'last_error' => 'No final payout status after 7 days.']);

        $this->info("Reconciled {$checked} gateway transaction(s).");
        return self::SUCCESS;
    }
}
