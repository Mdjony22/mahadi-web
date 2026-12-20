<?php

namespace App\Console\Commands;

use App\Services\SoftApiService;
use Illuminate\Console\Command;

class SyncSoftApiGamesCommand extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'game:sync-softapi {--limit=0 : Number of games to fetch and sync (0 for all)}';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Auto-sync active providers and games catalog from SoftAPI (World Casino API)';

    /**
     * Execute the console command.
     */
    public function handle(): int
    {
        $this->info('Connecting to SoftAPI (World Casino API)...');
        $limit = (int) $this->option('limit');

        // Check GGR Wallet Balance
        $ggr = SoftApiService::getGgrBalance();
        if ($ggr['success']) {
            $this->info("SoftAPI Billing Balance: {$ggr['wallet']} {$ggr['currency']}");
        }

        // Sync Catalog
        $this->info("Fetching and syncing up to {$limit} games...");
        $result = SoftApiService::syncCatalog($limit);

        if ($result['success']) {
            $this->info($result['message']);
            return Command::SUCCESS;
        }

        $this->error('Sync failed: ' . ($result['message'] ?? 'Unknown error'));
        return Command::FAILURE;
    }
}
