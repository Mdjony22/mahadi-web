<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use App\Models\Agent;
use App\Models\AgentProfile;
use App\Models\AgentTransaction;
use App\Models\ActivityLog;
use App\Models\User;
use Illuminate\Support\Facades\DB;

class ConvertAgentCommissionsCommand extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'agent:convert-commissions {agent_id? : Optional specific agent ID to convert}';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Atomically convert accumulated Agent Commission Balance to Main Balance (Runs daily at 12:00 AM)';

    /**
     * Execute the console command.
     */
    public function handle(): int
    {
        $specificAgentId = $this->argument('agent_id');

        // If running scheduled bulk conversion and auto conversion is disabled by admin, skip
        if (!$specificAgentId && \App\Models\Setting::get('agent_auto_convert_commission', '1') === '0') {
            $this->info('Automatic commission conversion is currently disabled by Administrator.');
            return Command::SUCCESS;
        }

        $query = Agent::query();
        if ($specificAgentId) {
            $query->where('id', $specificAgentId);
        } else {
            $query->where('commission_balance', '>', 0);
        }

        $agents = $query->get();

        if ($agents->isEmpty()) {
            $this->info('No agents found with positive commission balance to convert.');
            return Command::SUCCESS;
        }

        $totalConverted = 0;
        $convertedAgentsCount = 0;

        foreach ($agents as $agent) {
            try {
                DB::transaction(function () use ($agent, &$totalConverted, &$convertedAgentsCount) {
                    $lockedAgent = Agent::where('id', $agent->id)->lockForUpdate()->first();
                    if (!$lockedAgent || (float) $lockedAgent->commission_balance <= 0) {
                        return;
                    }

                    $amountToConvert = (float) $lockedAgent->commission_balance;

                    // Atomic transfer: commission_balance -> main balance
                    $lockedAgent->balance += $amountToConvert;
                    $lockedAgent->commission_balance = 0.00;
                    $lockedAgent->save();

                    // Sync with User & AgentProfile & Wallet
                    $user = User::where('username', $lockedAgent->username)->first();
                    if ($user) {
                        if ($user->wallet) {
                            $user->wallet->agent_balance = $lockedAgent->balance;
                            $user->wallet->agent_commission_balance = 0.00;
                            $user->wallet->save();
                        }
                        if ($user->agentProfile) {
                            $user->agentProfile->commission_balance = 0.00;
                            $user->agentProfile->save();
                        }
                    }

                    // Record in Agent Transactions
                    AgentTransaction::create([
                        'agent_id' => $lockedAgent->id,
                        'type' => 'deposit',
                        'amount' => $amountToConvert,
                        'fine' => 0.00,
                        'commission' => $amountToConvert,
                        'target_user_identifier' => 'Daily Commission Conversion (৳' . number_format($amountToConvert, 2) . ')',
                    ]);

                    ActivityLog::log(
                        'Commission Converted',
                        "Converted ৳" . number_format($amountToConvert, 2) . " Commission Balance to Main Balance for Agent {$lockedAgent->username} ({$lockedAgent->code}). New Main Balance: ৳" . number_format($lockedAgent->balance, 2),
                        'agent',
                        $lockedAgent->id,
                        $lockedAgent->name
                    );

                    $totalConverted += $amountToConvert;
                    $convertedAgentsCount++;
                });
            } catch (\Exception $e) {
                $this->error("Failed to convert commission for Agent #{$agent->id}: " . $e->getMessage());
            }
        }

        $this->info("Successfully converted ৳" . number_format($totalConverted, 2) . " for {$convertedAgentsCount} agent(s).");
        return Command::SUCCESS;
    }
}
