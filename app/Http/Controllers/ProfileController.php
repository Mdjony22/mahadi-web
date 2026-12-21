<?php

namespace App\Http\Controllers;

use App\Models\User;
use App\Models\Player;
use App\Models\Wallet;
use App\Models\Setting;
use App\Models\Transaction;
use App\Models\DepositRequest;
use App\Models\WithdrawalRequest;
use App\Models\UserLoginLog;
use App\Models\Bonus;
use App\Models\UserBonus;
use App\Models\Notification;
use App\Models\BetRecord;
use App\Models\Voucher;
use App\Models\VoucherClaim;
use App\Models\UserReward;
use App\Models\PlayerAgentRequest;
use App\Models\UserPaymentNumber;
use App\Services\AgentSecurityService;
use App\Services\IdentitySecurityService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\DB;

class ProfileController extends Controller
{
    /**
     * Resolve authenticated user across web and player guards
     */
    protected function getAuthenticatedUser()
    {
        return Auth::guard('player')->user() ?? Auth::user();
    }

    public function index(Request $request)
    {
        $user = $this->getAuthenticatedUser();
        if (!$user) {
            return redirect()->route('login');
        }

        $locale = session('locale', 'bn');

        // Dynamic Wallet metrics - Single Main Wallet structure
        $wallet = method_exists($user, 'wallet') ? $user->wallet : null;

        $bonusBalance = $wallet ? (float)($wallet->bonus_balance ?? 0.00) : (float)($user->bonus_balance ?? 0.00);
        $totalBalance = $wallet ? (float)$wallet->balance : (float)($user->balance ?? 0.00);
        $availableBalance = $totalBalance + $bonusBalance;
        $referralIncome = $wallet ? $wallet->referral_balance : 0.00;
        $affiliateIncome = $wallet ? $wallet->affiliate_balance : 0.00;
        $agentCommission = $wallet ? $wallet->agent_balance : 0.00;

        // User & Player IDs resolution
        $playerModel = ($user instanceof Player) ? $user : Player::where('id', $user->id)->orWhere('username', $user->username)->first();
        if (!$playerModel && isset($user->username)) {
            $playerModel = Player::where('username', $user->username)->first();
        }
        $playerId = $playerModel ? $playerModel->id : (int)$user->id;
        $canonicalUserId = $playerId;
        $userPlayerIds = array_values(array_unique(array_filter([$canonicalUserId, $playerId, (int)$user->id])));

        // Dynamic Referral stats (New Dedicated Referral Architecture)
        $refAccount = null;
        if ($playerModel) {
            $refAccount = $playerModel->ownReferralAccount ?? \App\Models\ReferralAccount::where('player_id', $playerModel->id)->first();
        }
        if (!$refAccount) {
            $refAccount = \App\Models\ReferralAccount::where('username', $user->username)->first();
        }

        $referralIncome = $refAccount ? (float)$refAccount->total_earned : 0.00;
        $totalReferralsCount = $refAccount ? \App\Models\Player::where('referral_account_id', $refAccount->id)->count() : 0;
        $todayIncome = $refAccount ? (float)\App\Models\ReferralCommission::where('referral_account_id', $refAccount->id)->where('status', 'credited')->whereBetween('created_at', \App\Helpers\DateHelper::getBdTodayRange())->sum('commission_amount') : 0.00;
        $monthlyIncome = $refAccount ? (float)\App\Models\ReferralCommission::where('referral_account_id', $refAccount->id)->where('status', 'credited')->whereBetween('created_at', \App\Helpers\DateHelper::getBdThisMonthRange())->sum('commission_amount') : 0.00;

        $pendingWithdraw = WithdrawalRequest::whereIn('user_id', $userPlayerIds)->where('status', 'pending')->sum('amount');
        $completedWithdraw = WithdrawalRequest::whereIn('user_id', $userPlayerIds)->where('status', 'approved')->sum('amount');
        $totalDeposited = DepositRequest::whereIn('user_id', $userPlayerIds)->where('status', 'approved')->sum('amount');
        $totalTransactionsCount = 0; // Calculated dynamically below from $unifiedLogs


        // 1. Turnover Calculations
        $playerModel = Player::where('username', $user->username)->first();
        $skipTurnover = (bool) ($user->skip_turnover || ($playerModel && $playerModel->skip_turnover));

        // Required turnover: strictly all incoming funds credited to player account (deposit, agent, admin add, referral transfer, bonus, voucher)
        $incomingTypes = [
            'deposit',
            'gateway_deposit',
            'agent_deposit',
            'agent_credit',
            'topup',
            'admin_credit',
            'credit',
            'referral',
            'referral_transfer',
            'bonus',
            'voucher',
        ];

        $incomingTxTotal = (float) Transaction::where(function($q) use ($canonicalUserId, $playerId) {
            $q->where('user_id', $canonicalUserId);
            if ($playerId) {
                $q->orWhere('player_id', $playerId);
            }
        })->whereIn('type', $incomingTypes)
          ->where(function($q) {
              $q->whereNull('status')->orWhere('status', 'completed')->orWhere('status', 'approved');
          })->sum('amount');

        $depositGatewayTotal = (float) DepositRequest::where(function($q) use ($canonicalUserId, $playerId, $userPlayerIds) {
            $q->whereIn('user_id', $userPlayerIds);
            if ($playerId) {
                $q->orWhere('player_id', $playerId);
            }
        })->where('status', 'approved')->sum('amount');

        $agentTxTotal = (float) \App\Models\AgentTransaction::where('type', 'deposit')
            ->where(function($q) use ($user, $playerModel) {
                $q->where('target_user_identifier', $user->username)
                  ->orWhere('target_user_identifier', (string)$user->id);
                if ($playerModel) {
                    $q->orWhere('target_user_identifier', $playerModel->player_id);
                }
            })->sum('amount');

        $rawRequiredTurnover = max($incomingTxTotal, $depositGatewayTotal, $agentTxTotal, (float)($playerModel->total_deposited ?? 0));
        $turnoverRequired = round($rawRequiredTurnover, 2);

        // Completed turnover: strictly total bet stake/wagering placed (excluding win/loss profit calculation)
        $totalBetAmount = (float) BetRecord::where(function($q) use ($canonicalUserId, $playerId) {
            $q->where('user_id', $canonicalUserId);
            if ($playerId) {
                $q->orWhere('player_id', $playerId);
            }
        })->whereNotIn(\DB::raw('LOWER(status)'), ['refunded', 'cancelled'])->sum('amount');
        $rawCompletedTurnover = max($totalBetAmount, (float)($playerModel->current_turnover ?? 0));
        $turnoverCompleted = round($rawCompletedTurnover, 2);

        // Turnover remaining and progress percentage
        $turnoverRemaining = max(0.00, round($turnoverRequired - $turnoverCompleted, 2));
        $turnoverPercentage = $turnoverRequired > 0 ? min(100, round(($turnoverCompleted / $turnoverRequired) * 100)) : 100;

        // 2. Bet History (Only resolved Win/Loss records; exclude pending/launch records)
        $betRecordsQuery = BetRecord::where(function($q) use ($canonicalUserId, $playerId) {
            $q->where('user_id', $canonicalUserId);
            if ($playerId) {
                $q->orWhere('player_id', $playerId);
            }
        })
        ->whereNotIn(\DB::raw('LOWER(status)'), ['pending', 'open', 'unsettled', 'refunded'])
        ->where(function($q) {
            $q->whereIn(\DB::raw('LOWER(status)'), ['win', 'loss', 'lose', 'won', 'settled'])
              ->orWhere('win_amount', '>', 0)
              ->orWhere('amount', '>', 0);
        });
        if ($request->filled('game_filter') && $request->game_filter === '9wicket') {
            $betRecordsQuery->where(function($q) {
                $q->where('game_name', 'like', '%9Wicket%')
                  ->orWhere('game_uid', '9W')
                  ->orWhere('bet_id', 'like', '%9W%');
            });
        }
        $betRecords = $betRecordsQuery->latest()->paginate(10, ['*'], 'bet_page');

        // 3. Local Records (Agent Withdrawal Requests)
        $localRecords = PlayerAgentRequest::where(function($q) use ($playerId, $user) {
            if ($playerId) {
                $q->where('player_id', $playerId);
            } else {
                $q->whereHas('player', fn($pq) => $pq->where('username', $user->username));
            }
        })->latest()->get();

        // 4. Bonus Records
        $bonusRecords = Transaction::whereIn('user_id', $userPlayerIds)
            ->whereIn('type', ['bonus', 'referral', 'cashback', 'commission'])
            ->latest()
            ->paginate(10, ['*'], 'bonus_page');

        // 5. Unified Complete Transaction Records Stream (Deduplicated, Live Status & Processed By Mapped)
        $txTypeFilter = strtolower($request->get('type', 'all'));
        $unifiedLogs = collect();
        $processedReferenceIds = [];

        // A. Process Gateway Withdrawal Requests (Admin Withdrawals)
        $adminWithdrawals = WithdrawalRequest::whereIn('user_id', $userPlayerIds)->latest()->get();
        foreach ($adminWithdrawals as $wd) {
            $refId = 'WD-' . str_pad($wd->id, 6, '0', STR_PAD_LEFT);
            $processedReferenceIds[] = $refId;
            $processedReferenceIds[] = 'WD-' . $wd->id;

            $methodName = $wd->payment_method ?: ($wd->method ?: 'Gateway');
            $unifiedLogs->push((object)[
                'id' => 'wd_' . $wd->id,
                'source' => 'withdrawal_request',
                'type' => 'admin_withdrawal',
                'type_label' => $locale === 'bn' ? 'এডমিন উইথড্র' : 'Admin Withdrawal',
                'amount' => (float)$wd->amount,
                'balance_after' => null,
                'description' => "Withdrawal Request: {$methodName}" . ($wd->account_number ? " ({$wd->account_number})" : ''),
                'processed_by' => "Admin Gateway ({$methodName})",
                'account_number' => $wd->account_number ?: 'N/A',
                'reference_id' => $refId,
                'status' => strtolower($wd->status ?: 'pending'),
                'created_at' => $wd->created_at,
            ]);
        }

        // B. Process Agent Withdrawal Requests (Agent Withdrawals)
        $agentWithdrawals = PlayerAgentRequest::with('agent')
            ->where(function($q) use ($playerId, $user) {
                if ($playerId) {
                    $q->where('player_id', $playerId);
                } else {
                    $q->whereHas('player', function($pq) use ($user) {
                        $pq->where('username', $user->username);
                    });
                }
            })
            ->latest()
            ->get();

        foreach ($agentWithdrawals as $par) {
            $refId = $par->request_number ?: ('PAR-' . str_pad($par->id, 6, '0', STR_PAD_LEFT));
            $processedReferenceIds[] = $refId;
            $processedReferenceIds[] = 'PAR-' . $par->id;

            $agentName = $par->agent ? ($par->agent->name ?? $par->agent->username) : 'Agent';
            $agentCode = $par->agent ? ($par->agent->code ?? '') : '';
            $agentLabel = $agentCode ? "{$agentName} ({$agentCode})" : $agentName;
            $methodName = $par->payment_method ?: 'Mobile Banking';

            $unifiedLogs->push((object)[
                'id' => 'par_' . $par->id,
                'source' => 'agent_withdrawal_request',
                'type' => 'agent_withdrawal',
                'type_label' => $locale === 'bn' ? 'এজেন্ট উইথড্র' : 'Agent Withdrawal',
                'amount' => (float)$par->amount,
                'balance_after' => null,
                'description' => "Agent Withdrawal: via {$agentLabel} - {$methodName}" . ($par->account_number ? " ({$par->account_number})" : ''),
                'processed_by' => "Agent: {$agentLabel}",
                'account_number' => $par->account_number ?: 'N/A',
                'reference_id' => $refId,
                'status' => strtolower($par->status ?: 'pending'),
                'created_at' => $par->created_at,
            ]);
        }

        // C. Process Gateway Deposit Requests (Admin / Gateway Deposits)
        $gatewayDeposits = DepositRequest::whereIn('user_id', $userPlayerIds)
            ->with('depositMethod')
            ->latest()
            ->get();

        foreach ($gatewayDeposits as $dep) {
            $refId = $dep->transaction_id ?: ('DEP-' . str_pad($dep->id, 6, '0', STR_PAD_LEFT));
            $processedReferenceIds[] = $refId;
            $processedReferenceIds[] = 'DEP-' . $dep->id;
            if ($dep->transaction_id) {
                $processedReferenceIds[] = $dep->transaction_id;
            }

            $methodName = $dep->depositMethod->name ?? $dep->method ?? 'Gateway';
            $sourceLabel = ($locale === 'bn' ? 'ম্যানুয়াল ডিপোজিট' : 'Manual Deposit');
            $processedBy = "Payment Gateway ({$methodName})";

            $unifiedLogs->push((object)[
                'id' => 'dep_' . $dep->id,
                'source' => 'deposit_request',
                'deposit_source' => 'admin',
                'type' => 'deposit',
                'type_label' => $sourceLabel,
                'amount' => (float)$dep->amount,
                'balance_after' => null,
                'description' => ($locale === 'bn' ? "ডিপোজিট: {$methodName}" : "Deposit: {$methodName}") . ($dep->sender_number ? " ({$dep->sender_number})" : ''),
                'processed_by' => $processedBy,
                'account_number' => $dep->sender_number ?: ($dep->transaction_id ?: 'N/A'),
                'reference_id' => $refId,
                'status' => strtolower($dep->status ?: 'pending'),
                'created_at' => $dep->created_at,
            ]);
        }

        // D. Process All Other General Transactions (Bonus, Referral, Refund, Agent Deposit, etc.)
        $betExcludedTypes = ['bet', 'win', 'game_bet', 'wager', 'stake', 'debit_bet', 'casino_bet', 'bet_refund', 'bet_rollback', 'bet_cancel', 'game_win', 'game_loss'];
        $rawTransactions = Transaction::whereIn('user_id', $userPlayerIds)
            ->whereNotIn('type', $betExcludedTypes)
            ->where(function($q) {
                $q->whereNull('description')
                  ->orWhere(function($sub) {
                      $sub->where('description', 'not like', '%Bet Refund%')
                          ->where('description', 'not like', '%Game Play%')
                          ->where('description', 'not like', '%Bet Cancel%')
                          ->where('description', 'not like', '%Bet Rollback%')
                          ->where('description', 'not like', '%Bet:%')
                          ->where('description', 'not like', '%(Bet:%');
                  });
            })
            ->latest()
            ->get();

        foreach ($rawTransactions as $tx) {
            $descLower = strtolower($tx->description ?? '');
            $txType = strtolower($tx->type ?? 'transaction');

            // Strictly filter out any betting, gameplay or bet refund records
            if (
                in_array($txType, $betExcludedTypes)
                || str_contains($descLower, 'bet refund')
                || str_contains($descLower, 'game play')
                || str_contains($descLower, 'bet cancel')
                || str_contains($descLower, 'bet rollback')
                || str_contains($descLower, '(bet:')
                || str_starts_with($descLower, 'bet:')
            ) {
                continue;
            }

            // Deduplicate if this transaction is linked to an already processed request
            if ($tx->reference_id && in_array($tx->reference_id, $processedReferenceIds)) {
                continue;
            }

            // Determine human-readable type label and source
            if (in_array($txType, ['agent_deposit', 'agent_credit'])) {
                $typeLabel = $locale === 'bn' ? 'এজেন্ট ডিপোজিট' : 'Agent Deposit';
                $processedBy = 'Agent Transfer';
            } elseif (in_array($txType, ['refund', 'refunded'])) {
                $typeLabel = $locale === 'bn' ? 'রিফান্ড' : 'Refund';
                $processedBy = 'System Refund';
            } elseif (in_array($txType, ['referral', 'referral_commission', 'commission'])) {
                $typeLabel = $locale === 'bn' ? 'রেফারেল কমিশন' : 'Referral Commission';
                $processedBy = 'Referral Program';
            } elseif (in_array($txType, ['bonus', 'reward', 'daily_checkin', 'claim'])) {
                $typeLabel = $locale === 'bn' ? 'বোনাস ও রিওয়ার্ড' : 'Bonus & Reward';
                $processedBy = 'System Bonus';
            } else {
                $typeLabel = ucfirst(str_replace('_', ' ', $txType));
                $processedBy = 'System';
            }

            // Normalize status accurately: Refunds & Rejections must never show completed/success
            $txStatus = strtolower($tx->status ?: 'completed');
            if (in_array($txType, ['refund', 'refunded']) || str_contains($descLower, 'refund')) {
                $txStatus = 'refunded';
            } elseif (in_array($txType, ['reject', 'rejected', 'declined']) || str_contains($descLower, 'reject') || str_contains($descLower, 'declined')) {
                $txStatus = 'rejected';
            } elseif (in_array($txType, ['cancel', 'cancelled', 'canceled']) || str_contains($descLower, 'cancel')) {
                $txStatus = 'cancelled';
            }

            $txAccountNo = $tx->account_number ?? 'N/A';
            if (($txAccountNo === 'N/A' || empty($txAccountNo)) && preg_match('/(?:to\s+|account\s+|number\s+|\()?(01[3-9]\d{8})\b/i', $tx->description ?? '', $phoneMatch)) {
                $txAccountNo = $phoneMatch[1];
            }

            $unifiedLogs->push((object)[
                'id' => 'tx_' . $tx->id,
                'source' => 'transaction',
                'type' => $txType,
                'type_label' => $typeLabel,
                'amount' => (float)$tx->amount,
                'balance_after' => $tx->balance_after ? (float)$tx->balance_after : null,
                'description' => $tx->description ?: $typeLabel,
                'processed_by' => $processedBy,
                'account_number' => $txAccountNo,
                'reference_id' => $tx->reference_id ?: ('TRX-' . str_pad($tx->id, 6, '0', STR_PAD_LEFT)),
                'status' => $txStatus,
                'created_at' => $tx->created_at,
            ]);
        }

        // Set total transactions count based on deduplicated, non-betting unified logs
        $totalTransactionsCount = $unifiedLogs->count();

        // E. Sort all logs by created_at descending
        $sortedLogs = $unifiedLogs->sortByDesc(function ($item) {
            return $item->created_at ? $item->created_at->timestamp : 0;
        })->values();

        // F. Filter by Selected Tab
        if ($txTypeFilter === 'deposit') {
            $sortedLogs = $sortedLogs->filter(function ($item) {
                return in_array(strtolower($item->type), ['deposit', 'gateway_deposit', 'agent_deposit', 'topup', 'credit', 'admin_credit']);
            });
        } elseif ($txTypeFilter === 'withdraw') {
            $sortedLogs = $sortedLogs->filter(function ($item) {
                return in_array(strtolower($item->type), ['withdraw', 'withdrawal', 'admin_withdrawal', 'agent_withdrawal', 'cashout', 'debit', 'admin_debit']);
            });
        } elseif ($txTypeFilter === 'bonus') {
            $sortedLogs = $sortedLogs->filter(function ($item) {
                return in_array(strtolower($item->type), ['bonus', 'referral', 'cashback', 'commission', 'reward', 'daily_checkin', 'claim']);
            });
        }

        // G. Paginate Results
        $page = (int) $request->get('tx_page', 1);
        $perPage = 20;
        $paginatedLogs = new \Illuminate\Pagination\LengthAwarePaginator(
            $sortedLogs->slice(($page - 1) * $perPage, $perPage)->values(),
            $sortedLogs->count(),
            $perPage,
            $page,
            ['path' => route('profile.index'), 'pageName' => 'tx_page', 'query' => $request->query()]
        );

        $transactions = $paginatedLogs;
        $deposits = DepositRequest::whereIn('user_id', $userPlayerIds)->with('depositMethod')->latest()->paginate(10, ['*'], 'dep_page');
        $withdrawals = WithdrawalRequest::whereIn('user_id', $userPlayerIds)->latest()->paginate(10, ['*'], 'wd_page');

        // 6. Claim Vouchers & User Rewards
        $voucherClaims = VoucherClaim::where(function($q) use ($userPlayerIds) {
            $q->whereIn('user_id', $userPlayerIds)->orWhereIn('player_id', $userPlayerIds);
        })->with('voucher')->latest()->get();

        $claimedVoucherIds = $voucherClaims->pluck('voucher_id')->filter()->toArray();

        $availableVouchers = Voucher::active()
            ->where(function($q) use ($userPlayerIds) {
                $q->whereNull('assigned_player_id')
                  ->orWhereIn('assigned_player_id', $userPlayerIds);
            })
            ->whereNotIn('id', $claimedVoucherIds)
            ->latest()
            ->get();

        $userRewards = UserReward::where(function($q) use ($userPlayerIds) {
            $q->whereIn('user_id', $userPlayerIds)->orWhereIn('player_id', $userPlayerIds);
        })->latest()->get();

        $liveSupportUrl = Setting::get('live_support_url', 'https://t.me/your_live_support_link');
        $whatsappNumber = Setting::get('whatsapp_support_number', '+8801700000000');
        $playerIdDisplay = !empty($playerModel?->player_id) ? $playerModel->player_id : (!empty($user->player_id) ? $user->player_id : ('Lak' . str_pad($user->id, 4, '0', STR_PAD_LEFT)));
        $playerIdDisplay = preg_replace('/^LAK[-_]?(?=Lak)/i', '', (string)$playerIdDisplay);

        $player = $playerModel ?: $user;

        return view('profile', compact(
            'player',
            'user',
            'playerIdDisplay',
            'locale',
            'totalBalance',
            'availableBalance',
            'bonusBalance',
            'referralIncome',
            'affiliateIncome',
            'agentCommission',
            'todayIncome',
            'monthlyIncome',
            'pendingWithdraw',
            'completedWithdraw',
            'totalDeposited',
            'totalTransactionsCount',
            'turnoverRequired',
            'turnoverCompleted',
            'turnoverRemaining',
            'turnoverPercentage',
            'betRecords',
            'localRecords',
            'bonusRecords',
            'transactions',
            'deposits',
            'withdrawals',
            'totalReferralsCount',
            'voucherClaims',
            'userRewards',
            'availableVouchers',
            'liveSupportUrl',
            'whatsappNumber'
        ));
    }

    public function claimVoucher(Request $request)
    {
        $user = $this->getAuthenticatedUser();
        $isJson = $request->expectsJson() || $request->isJson() || $request->ajax();

        if (!$user) {
            if ($isJson) {
                return response()->json(['success' => false, 'message' => 'Please login to claim voucher.'], 401);
            }
            return redirect()->route('home')->with('error', 'Please login to claim voucher.');
        }

        $request->validate([
            'voucher_code' => 'required|string|max:50',
        ]);

        $code = strtoupper(trim(preg_replace('/\s+/', '', $request->voucher_code)));

        // 1. Resolve Player and User IDs accurately
        $playerModel = ($user instanceof Player) ? $user : Player::where('id', $user->id)->orWhere('username', $user->username)->first();
        if (!$playerModel && isset($user->username)) {
            $playerModel = Player::where('username', $user->username)->first();
        }
        $playerId = $playerModel ? $playerModel->id : (int)$user->id;
        $canonicalUserId = $playerId;
        $userPlayerIds = array_values(array_unique(array_filter([$canonicalUserId, $playerId, (int)$user->id])));

        // 2. Pre-check voucher existence
        $targetVoucher = Voucher::where('code', $code)->first();
        if (!$targetVoucher) {
            $msg = 'ভাউচার কোডটি সঠিক নয়। অনুগ্রহ করে কোডটি পুনরায় যাচাই করুন।';
            if ($isJson) {
                return response()->json(['success' => false, 'message' => $msg], 404);
            }
            return redirect()->back()->with('error', $msg);
        }

        // 3. Deposit & Eligibility Verification
        $isAssignedToCurrentPlayer = $targetVoucher->assigned_player_id && in_array((int)$targetVoucher->assigned_player_id, $userPlayerIds);
        $allowsWithoutDeposit = (bool)($playerModel?->allow_play_without_deposit ?? false);

        $hasSuccessfulDeposit = ((float)($playerModel?->total_deposited ?? 0) > 0)
            || DepositRequest::where(function($q) use ($userPlayerIds) {
                $q->whereIn('user_id', $userPlayerIds)->orWhereIn('player_id', $userPlayerIds);
            })->where('status', 'approved')->exists()
            || Transaction::where(function($q) use ($userPlayerIds) {
                $q->whereIn('user_id', $userPlayerIds)->orWhereIn('player_id', $userPlayerIds);
            })->whereIn('type', ['deposit', 'gateway_deposit', 'agent_deposit', 'agent_credit', 'agent_transfer', 'topup', 'admin_credit'])
            ->whereIn('status', ['approved', 'completed'])->exists()
            || \App\Models\AgentTransaction::where('type', 'deposit')
                ->where(function($q) use ($playerModel, $user) {
                    $q->where('target_user_identifier', $playerModel?->username ?? $user->username)
                      ->orWhere('target_user_identifier', (string)($playerModel?->id ?? $user->id));
                    if (!empty($playerModel?->player_id)) {
                        $q->orWhere('target_user_identifier', $playerModel->player_id);
                    }
                })->exists();

        // Enforce deposit requirement only if min_turnover is set or system rule applies, but exempt assigned/promotional vouchers
        if (!$hasSuccessfulDeposit && !$isAssignedToCurrentPlayer && !$allowsWithoutDeposit && (float)($targetVoucher->min_turnover ?? 0) > 0) {
            $msg = 'ভাউচার কোড ব্যবহার করার জন্য আপনার একাউন্টে অন্তত একবার সফলভাবে ডিপোজিট সম্পন্ন হতে হবে।';
            if ($isJson) {
                return response()->json(['success' => false, 'message' => $msg], 422);
            }
            return redirect()->back()->with('error', $msg);
        }

        try {
            $result = DB::transaction(function () use ($code, $userPlayerIds, $playerId, $playerModel, $user, $request) {
                // A. Row-level Lock on Voucher
                $voucher = Voucher::where('code', $code)->lockForUpdate()->first();

                if (!$voucher) {
                    throw new \DomainException('ভাউচার কোডটি সঠিক নয়। অনুগ্রহ করে কোডটি পুনরায় যাচাই করুন।', 404);
                }

                // B. Auto-deactivate & check expired, limit-reached, or inactive status
                if ($voucher->isExpired()) {
                    $voucher->update(['is_active' => false]);
                    throw new \DomainException('এই ভাউচার কোডের মেয়াদ শেষ হয়ে গিয়েছে।', 422);
                }

                if ($voucher->isLimitReached()) {
                    $voucher->update(['is_active' => false, 'is_redeemed' => true]);
                    throw new \DomainException('এই ভাউচারটির ব্যবহারের সর্বোচ্চ সীমা পূর্ণ হয়ে গিয়েছে।', 422);
                }

                if (!$voucher->is_active) {
                    throw new \DomainException('এই ভাউচার কোডটি বর্তমানে নিষ্ক্রিয় রয়েছে।', 422);
                }

                if ($voucher->is_redeemed && ($voucher->max_claims <= 1 || $voucher->isLimitReached())) {
                    throw new \DomainException('এই ভাউচার কোডটি ইতিমধ্যে ব্যবহার করা হয়েছে।', 422);
                }

                if ($voucher->assigned_player_id) {
                    if (!in_array((int)$voucher->assigned_player_id, $userPlayerIds)) {
                        throw new \DomainException('এই ভাউচার কোডটি আপনার অ্যাকাউন্টের জন্য সংরক্ষিত নয়।', 422);
                    }
                }

                // C. Row-level locked check for previous claim by this user/player
                $alreadyClaimed = VoucherClaim::where('voucher_id', $voucher->id)
                    ->where(function ($q) use ($userPlayerIds) {
                        $q->whereIn('user_id', $userPlayerIds)
                          ->orWhereIn('player_id', $userPlayerIds);
                    })
                    ->lockForUpdate()
                    ->exists();

                if ($alreadyClaimed) {
                    throw new \DomainException('আপনি ইতিমধ্যে এই ভাউচার কোডটি ব্যবহার করেছেন!', 422);
                }

                // D. Check turnover requirement if min_turnover is configured
                if ((float)$voucher->min_turnover > 0) {
                    $currentTurnover = max(
                        (float) ($playerModel?->current_turnover ?? 0.00),
                        (float) ($user->current_turnover ?? 0.00)
                    );
                    if ($currentTurnover < (float) $voucher->min_turnover) {
                        throw new \DomainException('এই ভাউচারটি দাবি করতে ন্যূনতম ৳' . number_format($voucher->min_turnover, 2) . ' টার্নওভার প্রয়োজন।', 422);
                    }
                }

                // E. Row-level Lock Player model and atomically credit Main Balance
                $playerLocked = Player::where('id', $playerId)->lockForUpdate()->first();
                if (!$playerLocked && isset($user->username)) {
                    $playerLocked = Player::where('username', $user->username)->lockForUpdate()->first();
                }
                if (!$playerLocked) {
                    throw new \DomainException('প্লেয়ার অ্যাকাউন্ট খুঁজে পাওয়া যায়নি।', 404);
                }

                $voucherAmount = (float) $voucher->amount;

                // Credit Main Balance and save
                $playerLocked->balance = round(((float)$playerLocked->balance) + $voucherAmount, 2);
                $playerLocked->addNonWithdrawableFunds($voucherAmount);
                $playerLocked->save();
                $newMainBal = (float)$playerLocked->balance;

                if (\Illuminate\Support\Facades\Schema::hasTable('wallets')) {
                    $walletLocked = Wallet::where('user_id', $playerLocked->id)->lockForUpdate()->first();
                    if ($walletLocked) {
                        $walletLocked->balance = round((float) $walletLocked->balance + $voucherAmount, 2);
                        $walletLocked->non_withdrawable_balance = round((float) ($walletLocked->non_withdrawable_balance ?? 0) + $voucherAmount, 2);
                        $walletLocked->required_turnover = $walletLocked->non_withdrawable_balance;
                        $walletLocked->save();
                    }
                }

                // F. Record Voucher Claim
                VoucherClaim::create([
                    'voucher_id' => $voucher->id,
                    'user_id' => $playerLocked->id,
                    'player_id' => $playerLocked->id,
                    'amount' => $voucherAmount,
                    'ip_address' => $request->ip(),
                ]);

                // G. Increment voucher claims and de-activate if max limit reached (0 or null means unlimited)
                $voucher->increment('claims_count');
                $voucher->refresh();
                if ((int) $voucher->max_claims === 1 || $voucher->isLimitReached()) {
                    $voucher->is_redeemed = true;
                    $voucher->is_active = false;
                }
                $voucher->save();

                // H. Create Authoritative Transaction Ledger Entry
                $tx = Transaction::create([
                    'user_id' => $playerLocked->id,
                    'player_id' => $playerLocked->id,
                    'type' => 'voucher',
                    'amount' => $voucherAmount,
                    'balance_after' => $newMainBal,
                    'description' => "Voucher Redeemed: {$voucher->code} (" . ($voucher->title ?: 'Promo Reward') . ")",
                    'reference_id' => 'VOUCHER-' . $voucher->code . '-' . $playerLocked->id . '-' . time(),
                    'status' => 'completed',
                ]);

                return [
                    'voucher' => $voucher,
                    'amount' => $voucherAmount,
                    'new_balance' => $newMainBal,
                    'transaction_id' => $tx->reference_id,
                ];
            });

            $successMsg = "🎉 অভিনন্দন! আপনি ভাউচার {$result['voucher']->code} থেকে ৳" . number_format($result['amount'], 2) . " মূল ব্যালেন্স পেয়েছেন!";
            if ($isJson) {
                return response()->json([
                    'success' => true,
                    'status' => 'success',
                    'message' => $successMsg,
                    'amount' => (float)$result['amount'],
                    'new_balance' => (float)$result['new_balance'],
                    'reference_id' => $result['transaction_id'],
                ]);
            }
            return redirect()->back()->with('success', $successMsg);
        } catch (\DomainException $de) {
            $code = $de->getCode() ?: 422;
            if ($isJson) {
                return response()->json(['success' => false, 'message' => $de->getMessage()], $code);
            }
            return redirect()->back()->with('error', $de->getMessage());
        } catch (\Exception $e) {
            \Illuminate\Support\Facades\Log::error("Voucher redemption transaction error: " . $e->getMessage());
            $errorMsg = 'ভাউচার ক্লেইম করতে সমস্যা হয়েছে। অনুগ্রহ করে আবার চেষ্টা করুন।';
            if ($isJson) {
                return response()->json(['success' => false, 'message' => $errorMsg], 500);
            }
            return redirect()->back()->with('error', $errorMsg);
        }
    }

    public function claimReward(Request $request)
    {
        $isJson = $request->expectsJson() || $request->isJson() || $request->ajax() || $request->wantsJson();
        $user = $this->getAuthenticatedUser();
        if (!$user) {
            if ($isJson) {
                return response()->json(['success' => false, 'message' => 'Please login to claim rewards.'], 401);
            }
            return redirect()->route('home')->with('error', 'Please login to claim rewards.');
        }

        // Check if user already claimed daily checkin today
        $claimedToday = UserReward::where(function($q) use ($user) {
                $q->where('user_id', $user->id)->orWhere('player_id', $user->id);
            })
            ->where('reward_type', 'daily_checkin')
            ->whereBetween('created_at', \App\Helpers\DateHelper::getBdTodayRange())
            ->exists();

        if ($claimedToday) {
            $msg = 'আজকের দৈনিক বোনাস ইতোমধ্যে ক্লেইম করা হয়েছে! আগামীকালের জন্য অপেক্ষা করুন।';
            if ($isJson) {
                return response()->json(['success' => false, 'message' => $msg], 422);
            }
            return redirect()->back()->with('warning', $msg);
        }

        $dailyBonusEnabled = Setting::get('daily_bonus_enabled', '1') === '1';
        if (!$dailyBonusEnabled) {
            $msg = 'দৈনিক বোনাস বর্তমানে এডমিন কর্তৃক স্থগিত রয়েছে।';
            if ($isJson) {
                return response()->json(['success' => false, 'message' => $msg], 422);
            }
            return redirect()->back()->with('warning', $msg);
        }

        $rewardAmount = (float) Setting::get('daily_bonus_amount', '25.00');
        $rewardPoints = (int) Setting::get('daily_bonus_points', '50');

        DB::beginTransaction();
        try {
            // Serialize claims per account and re-check under the lock: parallel requests used to pass the
            // "already claimed today" check together and credit the reward several times (audit 2026-12-12).
            if ($user instanceof Player) {
                $user = Player::whereKey($user->id)->lockForUpdate()->firstOrFail();
            } else {
                $lockedPlayer = Player::where('username', $user->username)->lockForUpdate()->first();
                if (!$lockedPlayer) {
                    DB::table($user->getTable())->where('id', $user->id)->lockForUpdate()->first();
                }
            }
            $claimedUnderLock = UserReward::where(function ($q) use ($user) {
                    $q->where('user_id', $user->id)->orWhere('player_id', $user->id);
                })
                ->where('reward_type', 'daily_checkin')
                ->whereBetween('created_at', \App\Helpers\DateHelper::getBdTodayRange())
                ->exists();
            if ($claimedUnderLock) {
                DB::rollBack();
                $msg = 'আজকের দৈনিক বোনাস ইতোমধ্যে ক্লেইম করা হয়েছে! আগামীকালের জন্য অপেক্ষা করুন।';
                if ($isJson) {
                    return response()->json(['success' => false, 'message' => $msg], 422);
                }
                return redirect()->back()->with('warning', $msg);
            }

            // Credit reward to bonus_balance exactly once
            if ($user instanceof Player) {
                $user->bonus_balance = round(((float)($user->bonus_balance ?? 0)) + $rewardAmount, 2);
                $user->save();
                $newBal = (float)$user->balance + (float)$user->bonus_balance;
            } elseif (method_exists($user, 'wallet') && $user->wallet) {
                $user->wallet->bonus_balance = round(((float)$user->wallet->bonus_balance) + $rewardAmount, 2);
                $user->wallet->save();
                $newBal = (float)$user->wallet->balance + (float)$user->wallet->bonus_balance;

                // Sync with decoupled Player record if legacy User was logged in
                $playerRecord = Player::where('username', $user->username)->first();
                if ($playerRecord) {
                    $playerRecord->bonus_balance = round(((float)($playerRecord->bonus_balance ?? 0)) + $rewardAmount, 2);
                    $playerRecord->save();
                }
            } else {
                $newBal = 0.00;
            }

            UserReward::create([
                'user_id' => $user->id,
                'player_id' => $user->id,
                'reward_type' => 'daily_checkin',
                'title' => 'Daily Attendance & Loyalty Reward',
                'amount' => $rewardAmount,
                'points' => $rewardPoints,
                'status' => 'claimed',
                'claimed_at' => now(),
            ]);

            Transaction::create([
                'user_id' => $user->id,
                'type' => 'bonus',
                'amount' => $rewardAmount,
                'balance_after' => $newBal,
                'description' => "Daily Check-in Reward Claimed (৳{$rewardAmount} + {$rewardPoints} Points)",
                'reference_id' => 'REWARD-' . date('Ymd') . '-' . $user->id,
                'status' => 'completed',
            ]);

            DB::commit();

            $successMsg = "🎁 দৈনিক রিওয়ার্ড সফলভাবে যুক্ত হয়েছে! ৳{$rewardAmount} বোনাস ব্যালেন্স এবং {$rewardPoints} লয়ালটি পয়েন্ট পেয়েছেন।";
            if ($isJson) {
                return response()->json([
                    'success' => true,
                    'message' => $successMsg,
                    'amount' => $rewardAmount,
                    'points' => $rewardPoints,
                    'new_balance' => $newBal,
                ]);
            }
            return redirect()->back()->with('success', $successMsg);
        } catch (\Exception $e) {
            DB::rollBack();
            \Illuminate\Support\Facades\Log::error("Reward claim error: " . $e->getMessage());
            $errMsg = 'রিওয়ার্ড ক্লেইম করতে সমস্যা হয়েছে। অনুগ্রহ করে পরবর্তীতে চেষ্টা করুন।';
            if ($isJson) {
                return response()->json(['success' => false, 'message' => $errMsg], 500);
            }
            return redirect()->back()->with('error', $errMsg);
        }
    }

    public function showRegisterForm(Request $request)
    {
        if (Auth::check() || Auth::guard('player')->check()) {
            return redirect()->route('profile.index');
        }

        if ($request->has('ref') || $request->has('referral') || $request->has('referral_code') || $request->has('code') || $request->has('r')) {
            $refVal = trim($request->query('ref') ?? $request->query('referral') ?? $request->query('referral_code') ?? $request->query('code') ?? $request->query('r'));
            if (!empty($refVal)) {
                session(['affiliate_ref' => $refVal, 'user_ref' => $refVal]);
            }
        }

        $captchaCode = rand(100000, 999999);
        session(['captcha_code' => (string) $captchaCode]);

        return view('register', compact('captchaCode'));
    }

    public function login(Request $request)
    {
        if (Auth::check() || Auth::guard('player')->check()) {
            return redirect()->route('profile.index');
        }

        $credentials = $request->validate([
            'username' => 'required',
            'password' => 'required',
        ]);

        $user = User::where('username', $request->username)
            ->orWhere('phone', $request->username)
            ->orWhere('email', $request->username)
            ->first();

        if ($user && Hash::check($request->password, $user->password)) {
            $playerRecord = Player::where('username', $user->username)->first();

            $isUserActive = ($user->status === 'active') && (bool)($user->is_active ?? true);
            $isPlayerActive = !$playerRecord || (($playerRecord->status === 'active') && (bool)($playerRecord->is_active ?? true));

            if (!$isUserActive || !$isPlayerActive) {
                return redirect()->back()->with('error', 'Your account has been suspended or blocked by administrator.');
            }

            $has2Fa = ($playerRecord && $playerRecord->hasTwoFactorEnabled()) || $user->hasTwoFactorEnabled();
            if ($has2Fa) {
                $challengeToken = \Illuminate\Support\Str::random(64);
                \Illuminate\Support\Facades\Cache::put('2fa_challenge_' . $challengeToken, [
                    'player_id' => $playerRecord ? $playerRecord->id : $user->id,
                    'remember' => $request->has('remember'),
                ], now()->addMinutes(5));

                if ($request->expectsJson() || $request->isJson() || $request->ajax()) {
                    return response()->json([
                        'success' => true,
                        'requires_2fa' => true,
                        'challenge_token' => $challengeToken,
                        'message' => 'Please enter the 6-digit code from your authenticator app to complete login.',
                    ]);
                }

                session(['2fa_challenge_token' => $challengeToken]);
                return redirect()->route('login.2fa');
            }

            Auth::login($user, $request->has('remember'));
            $request->session()->regenerate();

            $user->update([
                'last_login_at' => now(),
                'last_login_ip' => $request->ip(),
            ]);

            UserLoginLog::create([
                'user_id' => $user->id,
                'ip_address' => $request->ip(),
                'user_agent' => $request->header('User-Agent'),
                'device' => $request->header('User-Agent'),
                'logged_in_at' => now(),
            ]);

            return redirect()->route('profile.index')->with('success', 'Logged in successfully!');
        }

        return redirect()->back()->with('error', 'Invalid credentials username/phone or password!');
    }

    public function register(Request $request)
    {
        $request->validate([
            'name' => 'required|string|max:255',
            'username' => 'required|string|max:50|alpha_dash:ascii|not_regex:/^[0-9]+$/|unique:players,username',
            'phone' => 'required|string|max:20|unique:players,phone',
            'email' => 'nullable|email|max:255|unique:players,email',
            'password' => 'required|string|min:6|confirmed',
            'captcha' => 'nullable|string',
        ]);

        if (IdentitySecurityService::isUserPhoneTaken($request->phone)) {
            return redirect()->back()->withInput()->with('error', 'এই ফোন নম্বর দিয়ে ইতিমধ্যে একটি User একাউন্ট নিবন্ধিত রয়েছে।');
        }

        if ($request->filled('email') && IdentitySecurityService::isUserEmailTaken($request->email)) {
            return redirect()->back()->withInput()->with('error', 'এই ইমেইল এড্রেস দিয়ে ইতিমধ্যে একটি User একাউন্ট নিবন্ধিত রয়েছে।');
        }

        if ($request->filled('captcha')) {
            $sessCaptcha = session('captcha_code');
            if ($sessCaptcha && trim($request->captcha) !== $sessCaptcha) {
                return redirect()->back()->withInput()->with('error', 'Invalid Verification CAPTCHA code!');
            }
        }

        $isSmsVerificationRequired = \App\Models\Setting::get('registration_sms_verification_enabled', '0') === '1';
        if ($isSmsVerificationRequired) {
            if (!$request->filled('registration_token')) {
                return redirect()->back()->withInput()->with('error', 'নিবন্ধনের জন্য ফোন নম্বর ভেরিফিকেশন কোড (OTP) প্রদান করা আবশ্যক।');
            }

            $isValid = app(\App\Services\OtpVerificationService::class)->validateAndConsumeToken(
                $request->phone,
                'registration',
                $request->registration_token
            );

            if (!$isValid) {
                return redirect()->back()->withInput()->with('error', 'ওটিপি ভেরিফিকেশন টোকেনটি সঠিক নয় অথবা এর মেয়াদ শেষ হয়ে গেছে।');
            }
        }

        DB::beginTransaction();
        try {
            $referrer = null;
            $referralAccountId = null;
            $refInput = trim($request->referral_code ?? session('user_ref') ?? '');

            if (!empty($refInput)) {
                // 1. Check dedicated ReferralAccount by referral_code or username
                $refAccount = \App\Models\ReferralAccount::where('referral_code', $refInput)
                    ->orWhere('username', $refInput)
                    ->first();

                if ($refAccount && $refAccount->isActive()) {
                    $isSelf = (strtolower($refAccount->username) === strtolower(trim($request->username)))
                        || (!empty($refAccount->phone) && $refAccount->phone === trim($request->phone));

                    if (!$isSelf) {
                        $referralAccountId = $refAccount->id;
                        $referrer = $refAccount->player ?? ($refAccount->player_id ? Player::find($refAccount->player_id) : null);
                    }
                }

                // 2. Check Player referral_code
                if (!$referralAccountId) {
                    $playerReferrer = Player::where('referral_code', $refInput)
                        ->orWhere('username', $refInput)
                        ->first();

                    if ($playerReferrer && strtolower($playerReferrer->username) !== strtolower(trim($request->username))) {
                        $referrer = $playerReferrer;
                        if ($playerReferrer->referral_account_id) {
                            $referralAccountId = $playerReferrer->referral_account_id;
                        } elseif ($playerReferrer->ownReferralAccount) {
                            $referralAccountId = $playerReferrer->ownReferralAccount->id;
                        }
                    }
                }
            }

            $referralCode = 'LAK' . strtoupper(substr(md5(uniqid()), 0, 6));

            $user = User::create([
                'name' => $request->name,
                'username' => $request->username,
                'phone' => $request->phone,
                'email' => $request->email,
                'password' => Hash::make($request->password),
                'user_type' => 'player',
                'referral_code' => $referralCode,
                'referred_by' => $referrer ? $referrer->id : null,
                'phone_verified_at' => $isSmsVerificationRequired ? now() : null,
                'phone_verified_number' => $isSmsVerificationRequired ? \App\Services\OtpVerificationService::cleanPhoneNumber($request->phone) : null,
                'status' => 'active',
                'is_active' => true,
                'last_login_at' => now(),
                'last_login_ip' => $request->ip(),
            ]);

            // Sync with Player model
            $player = Player::firstOrCreate([
                'username' => $user->username,
            ], [
                'name' => $user->name,
                'phone' => $user->phone,
                'email' => $user->email,
                'password' => $user->password,
                'user_id' => $user->id,
                'referral_code' => $referralCode,
                'referred_by' => $referrer ? $referrer->id : null,
                'referral_account_id' => $referralAccountId,
                'phone_verified_at' => $isSmsVerificationRequired ? now() : null,
                'phone_verified_number' => $isSmsVerificationRequired ? \App\Services\OtpVerificationService::cleanPhoneNumber($request->phone) : null,
                'status' => 'active',
            ]);

            // Create initial wallet
            $wallet = $user->wallet()->create([
                'balance' => 0.00,
                'bonus_balance' => 0.00,
                'referral_balance' => 0.00,
                'affiliate_balance' => 0.00,
                'agent_balance' => 0.00,
                'currency' => Setting::get('site_currency', 'BDT'),
            ]);

            // Automatically bind user's registered phone as authorized payment number
            try {
                UserPaymentNumber::bindNumber($user->phone, $user->id, $user->username, 'registered');
            } catch (\Exception $e) {}

            // Check if active signup / registration bonus is configured in System Settings or Bonus table
            $rawBonusEnabled = Setting::get('register_bonus_enabled', '1');
            $regBonusEnabled = ($rawBonusEnabled === '1' || $rawBonusEnabled === 1 || $rawBonusEnabled === true || $rawBonusEnabled === 'true' || $rawBonusEnabled === 'on');
            $rawBonusAmount = Setting::get('register_bonus_amount', null);
            $regBonusAmount = ($rawBonusAmount !== null && $rawBonusAmount !== '') ? (float) $rawBonusAmount : 50.00;
            $signupBonus = Bonus::whereIn('type', ['signup', 'register', 'welcome'])->where('is_active', true)->first();

            $bonusAmountToCredit = 0.00;
            $bonusId = $signupBonus ? $signupBonus->id : null;

            if ($regBonusEnabled && $regBonusAmount > 0) {
                $bonusAmountToCredit = $regBonusAmount;
            } elseif ($signupBonus && $signupBonus->amount > 0 && $regBonusEnabled) {
                $bonusAmountToCredit = (float) $signupBonus->amount;
            }

            if ($bonusAmountToCredit > 0) {
                // Credit both main balance and bonus balance so user can see and use their bonus immediately
                $wallet->balance += $bonusAmountToCredit;
                $wallet->bonus_balance += $bonusAmountToCredit;

                // Configure wagering / turnover multiplier requirement
                $rawMultiplier = Setting::get('register_bonus_turnover_multiplier', '1.00');
                $turnoverMultiplier = is_numeric($rawMultiplier) ? (float) $rawMultiplier : 1.00;
                $requiredTurnover = $turnoverMultiplier > 0 ? round($bonusAmountToCredit * $turnoverMultiplier, 2) : 0.00;

                $wallet->required_turnover = ((float)($wallet->required_turnover ?? 0)) + $requiredTurnover;
                $wallet->save();

                // Sync required turnover for registration bonus
                $user->required_turnover = ((float)($user->required_turnover ?? 0)) + $requiredTurnover;
                $user->save();

                if ($player) {
                    $player->balance += $bonusAmountToCredit;
                    $player->bonus_balance += $bonusAmountToCredit;
                    $player->required_turnover = ((float)($player->required_turnover ?? 0)) + $requiredTurnover;
                    $player->save();
                }

                if (!$bonusId) {
                    $signupBonus = Bonus::firstOrCreate(
                        ['type' => 'signup'],
                        [
                            'name' => 'Sign Up Welcome Bonus',
                            'amount' => $bonusAmountToCredit,
                            'min_deposit' => 0.00,
                            'is_active' => true,
                        ]
                    );
                    $bonusId = $signupBonus ? $signupBonus->id : null;
                }

                UserBonus::create([
                    'user_id' => $user->id,
                    'bonus_id' => $bonusId,
                    'amount' => $bonusAmountToCredit,
                    'status' => 'claimed',
                ]);

                Transaction::create([
                    'user_id' => $user->id,
                    'type' => 'bonus',
                    'amount' => $bonusAmountToCredit,
                    'balance_after' => $wallet->balance,
                    'description' => "Welcome Registration Bonus credited (৳" . number_format($bonusAmountToCredit, 2) . ")",
                    'reference_id' => 'REG-BONUS-' . strtoupper(uniqid()),
                    'status' => 'completed',
                ]);
            }

            UserLoginLog::create([
                'user_id' => $user->id,
                'ip_address' => $request->ip(),
                'user_agent' => $request->header('User-Agent'),
                'device' => $request->header('User-Agent'),
                'logged_in_at' => now(),
            ]);

            // Agent Anti-Abuse Security Analysis (Module 5)
            try {
                AgentSecurityService::analyzeRegistration($user, $request->referral_code, $request);
            } catch (\Throwable $secEx) {
                \Illuminate\Support\Facades\Log::warning("AgentSecurityService registration analysis warning: " . $secEx->getMessage());
            }

            Auth::login($user);
            $request->session()->regenerate();
            DB::commit();

            return redirect()->route('profile.index')->with('success', 'Registration successful! Welcome to ' . (Setting::get('site_name') ?: config('app.name', 'Platform')));
        } catch (\Exception $e) {
            DB::rollBack();
            \Illuminate\Support\Facades\Log::error("Registration error: " . $e->getMessage());
            return redirect()->back()->with('error', 'রেজিস্ট্রেশন সম্পন্ন করতে সমস্যা হয়েছে। অনুগ্রহ করে আবার চেষ্টা করুন।');
        }
    }

    public function updatePassword(Request $request)
    {
        $isJson = $request->expectsJson() || $request->isJson() || $request->ajax() || $request->wantsJson();
        $user = $this->getAuthenticatedUser();
        if (!$user) {
            if ($isJson) {
                return response()->json(['success' => false, 'message' => 'Unauthorized'], 401);
            }
            return redirect()->route('home')->with('error', 'Unauthorized');
        }

        $newPassword = $request->input('password') ?? $request->input('new_password');
        $newPasswordConfirmation = $request->input('password_confirmation') ?? $request->input('new_password_confirmation');

        if (empty($newPassword) || strlen($newPassword) < 6) {
            $msg = 'পাসওয়ার্ড অবশ্যই কমপক্ষে ৬ অক্ষরের হতে হবে।';
            if ($isJson) {
                return response()->json(['success' => false, 'message' => $msg], 422);
            }
            return redirect()->back()->with('error', $msg);
        }

        if ($newPassword !== $newPasswordConfirmation) {
            $msg = 'নতুন পাসওয়ার্ড দুটি মিলছে না।';
            if ($isJson) {
                return response()->json(['success' => false, 'message' => $msg], 422);
            }
            return redirect()->back()->with('error', $msg);
        }

        if (!Hash::check($request->current_password, $user->password)) {
            $msg = 'বর্তমান পাসওয়ার্ডটি সঠিক নয়।';
            if ($isJson) {
                return response()->json(['success' => false, 'message' => $msg], 422);
            }
            return redirect()->back()->with('error', $msg);
        }

        $hashed = Hash::make($newPassword);
        $user->update(['password' => $hashed]);

        $player = Player::where('username', $user->username)->first();
        if ($player) {
            $player->update(['password' => $hashed]);
            // Keep this session, revoke every other session and remember-me cookie (audit 2026-12-12)
            $player->invalidateOtherSessions($request->hasSession() ? $request->session()->getId() : null);
        }

        $successMsg = 'পাসওয়ার্ড সফলভাবে পরিবর্তন করা হয়েছে!';
        if ($isJson) {
            return response()->json(['success' => true, 'message' => $successMsg]);
        }
        return redirect()->back()->with('success', $successMsg);
    }

    public function updatePin(Request $request)
    {
        $isJson = $request->expectsJson() || $request->isJson() || $request->ajax() || $request->wantsJson();
        $user = $this->getAuthenticatedUser();
        if (!$user) {
            if ($isJson) {
                return response()->json(['success' => false, 'message' => 'Unauthorized'], 401);
            }
            return redirect()->route('home')->with('error', 'Unauthorized');
        }

        $pin = $request->input('security_pin') ?? $request->input('pin');
        $pinConfirmation = $request->input('security_pin_confirmation') ?? $request->input('pin_confirmation');

        if (empty($pin) || !preg_match('/^\d{4}$/', $pin)) {
            $msg = 'সিকিউরিটি পিন অবশ্যই ৪-সংখ্যার হতে হবে।';
            if ($isJson) {
                return response()->json(['success' => false, 'message' => $msg], 422);
            }
            return redirect()->back()->with('error', $msg);
        }

        if (!empty($pinConfirmation) && $pin !== $pinConfirmation) {
            $msg = 'সিকিউরিটি পিন নিশ্চিতকরণ মিলছে না।';
            if ($isJson) {
                return response()->json(['success' => false, 'message' => $msg], 422);
            }
            return redirect()->back()->with('error', $msg);
        }

        // Changing the PIN requires the account password (audit 2026-12-12: a hijacked session could reset it silently)
        if (!$request->filled('current_password') || !Hash::check((string) $request->input('current_password'), (string) $user->password)) {
            $msg = 'পিন পরিবর্তনের জন্য বর্তমান পাসওয়ার্ড সঠিকভাবে দিন। (Current password is required.)';
            if ($isJson) {
                return response()->json(['success' => false, 'message' => $msg], 422);
            }
            return redirect()->back()->with('error', $msg);
        }

        $hashedPin = Hash::make($pin);
        $user->update(['security_pin' => $hashedPin]);

        $player = Player::where('username', $user->username)->first();
        if ($player) {
            $player->update(['security_pin' => $hashedPin]);
        }

        $successMsg = 'সিকিউরিটি পিন সফলভাবে আপডেট করা হয়েছে!';
        if ($isJson) {
            return response()->json(['success' => true, 'message' => $successMsg]);
        }
        return redirect()->back()->with('success', $successMsg);
    }

    public function updateProfile(Request $request)
    {
        $isJson = $request->expectsJson() || $request->isJson() || $request->ajax() || $request->wantsJson();
        $user = $this->getAuthenticatedUser();
        if (!$user) {
            if ($isJson) {
                return response()->json(['success' => false, 'message' => 'Unauthorized'], 401);
            }
            return redirect()->route('home')->with('error', 'Unauthorized');
        }

        $player = ($user instanceof Player) ? $user : Player::where('username', $user->username)->first();
        $userModel = ($user instanceof User) ? $user : User::where('username', $user->username)->first();

        $isPhoneVerified = ($player && method_exists($player, 'isPhoneVerified') && $player->isPhoneVerified())
            || !empty($user->phone_verified_at)
            || !empty($player?->phone_verified_at)
            || !empty($userModel?->phone_verified_at);

        $currentPhone = (string)($user->phone ?? ($player?->phone ?? ($userModel?->phone ?? '')));
        $submittedPhone = (string)($request->input('phone') ?? $currentPhone);

        $smsService = app(\App\Services\SmsService::class);
        $cleanSubmitted = $smsService->formatPhoneNumber($submittedPhone);
        $cleanCurrent = $smsService->formatPhoneNumber($currentPhone);

        $phoneChanged = ($cleanSubmitted !== $cleanCurrent && trim($submittedPhone) !== trim($currentPhone));

        if ($isPhoneVerified && $phoneChanged) {
            $errMsg = 'ভেরিফাইড ফোন নম্বর পরিবর্তন করা যাবে না। প্রয়োজনে কাস্টমার সাপোর্টের সাথে যোগাযোগ করুন।';
            if ($isJson) {
                return response()->json(['success' => false, 'message' => $errMsg], 422);
            }
            return redirect()->back()->with('error', $errMsg);
        }

        $request->validate([
            'name' => 'required|string|max:255',
            'phone' => $isPhoneVerified ? 'nullable|string' : 'required|string',
            'avatar' => 'nullable|image|max:2048',
        ]);

        $finalPhone = $isPhoneVerified ? $currentPhone : $submittedPhone;

        if (!$isPhoneVerified && $phoneChanged && IdentitySecurityService::isUserPhoneTaken($finalPhone, $user->id)) {
            $errMsg = 'এই ফোন নম্বরটি অন্য একটি একাউন্টে ব্যবহৃত হচ্ছে।';
            if ($isJson) {
                return response()->json(['success' => false, 'message' => $errMsg], 422);
            }
            return redirect()->back()->with('error', $errMsg);
        }

        $avatarPath = $user->avatar;
        if ($request->hasFile('avatar')) {
            $file = $request->file('avatar');
            $filename = 'avatar_' . $user->id . '_' . time() . '.' . \App\Support\SafeUpload::imageExtension($file);
            $destination = public_path('uploads/avatars');
            if (!file_exists($destination)) {
                mkdir($destination, 0777, true);
            }
            $file->move($destination, $filename);
            $avatarPath = 'uploads/avatars/' . $filename;
        }

        $userUpdate = [
            'name' => $request->name,
            'phone' => $finalPhone,
            'avatar' => $avatarPath,
        ];
        if (!$isPhoneVerified && $phoneChanged) {
            $userUpdate['phone_verified_at'] = null;
            $userUpdate['phone_verified_number'] = null;
        }
        $user->update($userUpdate);

        if ($userModel && $userModel->id !== $user->id) {
            $userModel->update($userUpdate);
        }

        if ($player && $player->id !== $user->id) {
            $playerUpdate = [
                'name' => $request->name,
                'phone' => $finalPhone,
            ];
            if (!$isPhoneVerified && $phoneChanged) {
                $playerUpdate['phone_verified_at'] = null;
                $playerUpdate['phone_verified_number'] = null;
            }
            $player->update($playerUpdate);
        }

        $successMsg = 'প্রোফাইল তথ্য সফলভাবে আপডেট হয়েছে!';
        if ($isJson) {
            return response()->json([
                'success' => true,
                'message' => $successMsg,
                'user' => [
                    'name' => $user->name,
                    'phone' => $finalPhone,
                    'is_phone_verified' => $isPhoneVerified,
                    'avatar' => $avatarPath,
                ],
            ]);
        }
        return redirect()->back()->with('success', $successMsg);
    }

    public function updateTheme(Request $request)
    {
        $defaultMode = Setting::get('theme_default_mode', 'dark');
        $mode = in_array($request->theme_mode, ['default', 'dark', 'light']) ? $request->theme_mode : $defaultMode;
        session(['player_theme_mode' => $mode]);

        $user = $this->getAuthenticatedUser();
        if ($user && isset($user->theme_mode)) {
            $user->theme_mode = $mode;
            $user->save();
        }

        if ($request->wantsJson() || $request->ajax()) {
            return response()->json(['success' => true, 'theme_mode' => $mode]);
        }

        return redirect()->back()->with('success', 'Theme preference updated.');
    }

    public function closeBanner(Request $request)
    {
        $request->session()->put('top_app_banner_closed', true);
        return response()->json(['success' => true]);
    }

    public function logout(Request $request)
    {
        Auth::guard('player')->logout();
        Auth::guard('web')->logout();

        if ($request->hasSession()) {
            $request->session()->forget([
                'player_id',
                'player_username',
                'phone_otp_verified',
                'impersonating',
                'top_app_banner_closed',
            ]);

            // Isolated logout: only rotate session if no other portal guard (admin, agent, referral) is logged in
            $otherGuardsActive = Auth::guard('admin')->check() || Auth::guard('agent')->check() || Auth::guard('referral')->check();
            if (!$otherGuardsActive) {
                $request->session()->regenerate();
            }
        }

        return redirect()->route('home');
    }
}

