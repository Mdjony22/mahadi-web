<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use App\Models\ActivityLog;
use App\Models\AdminAuditLog;
use App\Models\UserLoginLog;
use App\Models\Setting;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

class CleanupOldLogsCommand extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'logs:cleanup {--days= : Custom retention period in days}';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Safely cleanup activity logs and admin logs older than retention period (Runs daily at 12:00 AM Midnight)';

    /**
     * Execute the console command.
     */
    public function handle(): int
    {
        try {
            // 1. Activity Logs: Retain records from the most recent 24 hours. Automatically remove records older than 24 hours.
            $activityCutoff = now()->subHours(24);

            // Admin audit logs and bet records are intentionally NOT purged:
            // - bet_records are required for game-callback idempotency (late refunds/settlements)
            //   and for VIP cashback / referral commission history.
            // - admin_audit_logs are the financial audit trail of staff actions.
            // Archive them instead of deleting if table size becomes an issue.

            // 4. User Login Logs: Clean logs older than custom days or 7 days
            $daysOption = $this->option('days');
            $loginRetentionDays = ($daysOption !== null && is_numeric($daysOption)) ? max(1, (int) $daysOption) : 7;
            $loginCutoff = now()->subDays($loginRetentionDays);

            $this->info("Starting data retention cleanup...");
            $this->line("- Activity Logs cutoff (older than 24h): {$activityCutoff->toDateTimeString()}");
            $this->line("- Admin Audit Logs and Bet Records: retained (not purged)");
            $this->line("- User Login Logs cutoff (older than {$loginRetentionDays} days): {$loginCutoff->toDateTimeString()}");

            $deletedActivityLogs = $this->cleanupTable(ActivityLog::class, 'activity_logs', $activityCutoff);
            $deletedLoginLogs = $this->cleanupTable(UserLoginLog::class, 'user_login_logs', $loginCutoff);

            $summaryMessage = "Log cleanup completed successfully. Purged: {$deletedActivityLogs} activity logs, {$deletedLoginLogs} login logs. Audit logs and bet records retained.";
            
            $this->info($summaryMessage);
            Log::info($summaryMessage, [
                'deleted_activity_logs' => $deletedActivityLogs,
                'deleted_login_logs' => $deletedLoginLogs,
            ]);

            return Command::SUCCESS;
        } catch (\Throwable $e) {
            $errorMessage = "Log Cleanup process failed safely: " . $e->getMessage();
            $this->error($errorMessage);
            Log::error($errorMessage, [
                'exception' => $e,
                'trace' => $e->getTraceAsString(),
            ]);

            // Returning failure without throwing to preserve process isolation
            return Command::FAILURE;
        }
    }

    /**
     * Isolated chunked deletion for a specific log model.
     */
    private function cleanupTable(string $modelClass, string $tableName, \Carbon\Carbon $cutoffDate): int
    {
        $totalDeleted = 0;

        try {
            // Verify model and table scope explicitly for data integrity
            if (!class_exists($modelClass)) {
                $this->warn("Model class {$modelClass} does not exist. Skipping.");
                return 0;
            }

            do {
                $deletedInChunk = 0;
                
                // Perform chunked deletion inside safe isolated transaction
                DB::transaction(function () use ($modelClass, $cutoffDate, &$deletedInChunk) {
                    $ids = $modelClass::where('created_at', '<', $cutoffDate)
                        ->limit(500)
                        ->pluck('id');

                    if ($ids->isNotEmpty()) {
                        $deletedInChunk = $modelClass::whereIn('id', $ids)->delete();
                    }
                });

                $totalDeleted += $deletedInChunk;
            } while ($deletedInChunk > 0);

            $this->line("Cleaned {$totalDeleted} records from {$tableName}.");
        } catch (\Throwable $e) {
            $this->error("Error cleaning table {$tableName}: " . $e->getMessage());
            Log::error("Log Cleanup error on table {$tableName}: " . $e->getMessage());
        }

        return $totalDeleted;
    }
}
