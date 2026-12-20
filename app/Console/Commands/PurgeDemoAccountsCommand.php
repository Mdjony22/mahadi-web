<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use App\Models\Player;
use App\Models\Admin;
use App\Models\Agent;
use App\Models\DepositRequest;
use App\Models\WithdrawalRequest;
use App\Models\BetRecord;
use App\Models\Transaction;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

class PurgeDemoAccountsCommand extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'demo:cleanup {--force : Actually execute deletion after archiving} {--dry-run : Only inspect and report without making changes}';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Safely inspect, archive, and clean up confirmed demo/sample accounts from database';

    /**
     * Execute the console command.
     */
    public function handle(): int
    {
        $force = (bool) $this->option('force');
        $isDryRun = !$force || (bool) $this->option('dry-run');

        $this->info("==================================================");
        $this->info("     DEMO & SAMPLE ACCOUNTS AUDIT & CLEANUP      ");
        $this->info("==================================================");
        $this->line("Mode: " . ($isDryRun ? "<comment>DRY-RUN (Safe Inspection Only)</comment>" : "<fg=red;options=bold>LIVE CLEANUP (Archiving & Purging)</>"));
        $this->newLine();

        // 1. Identify Candidate Demo Players
        $demoPlayerUsernames = ['Demo1', 'Demo123', 'Demo876'];
        $demoPlayers = Player::whereIn('username', $demoPlayerUsernames)
            ->orWhere('email', 'like', '%@example.com')
            ->get();

        $this->info("Found " . $demoPlayers->count() . " candidate demo/sample player account(s):");
        $playerRows = [];
        foreach ($demoPlayers as $p) {
            $depCount = DepositRequest::where('player_id', $p->id)->count();
            $wdCount = WithdrawalRequest::where('player_id', $p->id)->count();
            $betCount = BetRecord::where('player_id', $p->id)->count();
            $txCount = Transaction::where('player_id', $p->id)->count();

            $playerRows[] = [
                $p->id,
                $p->username,
                $p->email,
                '৳ ' . number_format($p->balance, 2),
                $depCount,
                $wdCount,
                $betCount,
                $txCount,
            ];
        }

        $this->table(['ID', 'Username', 'Email', 'Balance', 'Deposits', 'Withdrawals', 'Bets', 'Transactions'], $playerRows);

        // 2. Identify Candidate Demo Admins
        $demoAdminUsernames = ['testm', 'admin_dep_tester', 'admin_wd_tester', 'admin_role_tester'];
        $demoAdmins = Admin::whereIn('username', $demoAdminUsernames)->get();

        $this->newLine();
        $this->info("Found " . $demoAdmins->count() . " candidate test/demo admin account(s):");
        $adminRows = [];
        foreach ($demoAdmins as $a) {
            $adminRows[] = [
                $a->id,
                $a->username,
                $a->name,
                $a->email,
                $a->status,
            ];
        }
        $this->table(['ID', 'Username', 'Name', 'Email', 'Status'], $adminRows);

        if ($isDryRun) {
            $this->newLine();
            $this->warn("DRY RUN COMPLETE: No database records were modified or deleted.");
            $this->line("To safely archive and purge these records in production, execute:");
            $this->line("<comment>php artisan demo:cleanup --force</comment>");
            return 0;
        }

        // Live execution with safety archive
        $this->newLine();
        $this->warn("Executing LIVE cleanup with automatic archiving...");

        // Ensure archive table exists
        if (!Schema::hasTable('archive_demo_accounts')) {
            Schema::create('archive_demo_accounts', function ($table) {
                $table->id();
                $table->string('account_type');
                $table->unsignedBigInteger('original_id');
                $table->string('username')->nullable();
                $table->string('email')->nullable();
                $table->decimal('balance', 16, 2)->default(0.00);
                $table->json('raw_data')->nullable();
                $table->timestamp('archived_at')->useCurrent();
            });
        }

        DB::transaction(function () use ($demoPlayers, $demoAdmins) {
            // Archive and remove demo players
            foreach ($demoPlayers as $p) {
                DB::table('archive_demo_accounts')->insert([
                    'account_type' => 'player',
                    'original_id' => $p->id,
                    'username' => $p->username,
                    'email' => $p->email,
                    'balance' => $p->balance,
                    'raw_data' => json_encode($p->toArray()),
                    'archived_at' => now(),
                ]);
                $p->delete();
            }

            // Archive and remove demo admins
            foreach ($demoAdmins as $a) {
                DB::table('archive_demo_accounts')->insert([
                    'account_type' => 'admin',
                    'original_id' => $a->id,
                    'username' => $a->username,
                    'email' => $a->email,
                    'balance' => 0.00,
                    'raw_data' => json_encode($a->toArray()),
                    'archived_at' => now(),
                ]);
                $a->roles()->detach();
                $a->delete();
            }
        });

        $this->info("Successfully archived and cleaned up demo accounts.");
        return 0;
    }
}
