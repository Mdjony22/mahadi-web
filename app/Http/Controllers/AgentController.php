<?php

namespace App\Http\Controllers;

use App\Models\Agent;
use App\Models\AgentProfile;
use App\Models\AgentTransaction;
use App\Models\AgentPaymentMethod;
use App\Models\AgentDeposit;
use App\Models\Player;
use App\Models\PlayerAgentRequest;
use App\Models\ActivityLog;
use App\Models\User;
use App\Models\Wallet;
use App\Models\Transaction;
use App\Models\Notification;
use App\Models\Setting;
use App\Models\ReferralCommission;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Str;

class AgentController extends Controller
{
    /**
     * Resolve the unified agent context (supporting both 'agent' guard and 'web' guard).
     * Returns an array [$user, $agentProfile, $agentModel].
     */
    private function resolveAgentContext()
    {
        $guardAgent = Auth::guard('agent')->user();
        $webUser = Auth::user();

        $agentModel = null;

        if ($guardAgent instanceof Agent) {
            $agentModel = $guardAgent;
        } elseif ($webUser instanceof Agent) {
            $agentModel = $webUser;
        } elseif ($webUser && ($webUser->user_type === 'agent' || $webUser->role === 'agent')) {
            $agentModel = Agent::where('username', $webUser->username)
                ->orWhere('code', $webUser->referral_code ?? null)
                ->first();
        }

        if (!$agentModel && $guardAgent) {
            $agentModel = $guardAgent;
        }

        if (!$agentModel) {
            return [null, null, null];
        }

        // Resolve or create corresponding AgentProfile linked strictly to agent_id
        $agentProfile = AgentProfile::where('agent_id', $agentModel->id)
            ->orWhere('agent_code', $agentModel->code)
            ->first();

        if (!$agentProfile) {
            $agentProfile = AgentProfile::firstOrCreate(
                ['agent_code' => $agentModel->code],
                [
                    'agent_id' => $agentModel->id,
                    'credit_limit' => 200000.00,
                    'used_limit' => 0.00,
                    'commission_rate' => ($agentModel && (float) $agentModel->commission_rate > 0) ? $agentModel->commission_rate : 5.00,
                    'withdraw_commission_rate' => $agentModel->withdraw_commission_rate ?? null,
                    'commission_balance' => $agentModel->commission_balance ?? 0.00,
                ]
            );
        }

        if (!$agentProfile->agent_id) {
            $agentProfile->agent_id = $agentModel->id;
            $agentProfile->save();
        }

        return [$agentModel, $agentProfile, $agentModel];
    }

    /**
     * Get authenticated agent model.
     */
    private function getAgent()
    {
        [$user, $agentProfile, $agentModel] = $this->resolveAgentContext();
        return $agentModel;
    }

    /**
     * Mobile-First Agent Home Page (Screenshot Layout)
     */
    public function home()
    {
        [$user, $agent, $agentModel] = $this->resolveAgentContext();

        if (!$user && !$agentModel) {
            return redirect()->route('agent.login')->with('error', 'Please login with an Agent account.');
        }

        $agentId = $agentModel ? $agentModel->id : ($agent ? $agent->id : 0);
        $agentCode = $agentModel->code ?? ($agent->agent_code ?? '1243077');

        // Balances: EPOS Limit = Main Balance
        $agentBalance = $agentModel ? (float) $agentModel->balance : ($user->wallet->agent_balance ?? 0.0);
        $commissionBalance = $agentModel ? (float) $agentModel->commission_balance : ($user->wallet->agent_commission_balance ?? 0.0);
        $todayCommission = $this->calculateTodayCommission($user, $agent, $agentModel);

        // Balance = Total Admin Balance + Deposit Balance (when admin_balance is null, balance already includes approved deposits)
        $totalDepositBalance = (float) AgentDeposit::where('agent_id', $agentId)->where('status', 'approved')->sum('amount');
        $adminBalance = (float) ($agentModel ? ($agentModel->admin_balance ?? $agentModel->balance) : ($user->wallet->agent_balance ?? 0.0));
        $totalBalance = $agentModel
            ? ($agentModel->admin_balance !== null ? round((float) $agentModel->admin_balance + $totalDepositBalance, 2) : (float) $agentModel->balance)
            : (float) ($user->wallet->agent_balance ?? 0.0);

        // Player-to-Agent request metrics
        $pendingRequests = PlayerAgentRequest::where('agent_id', $agentId)->where('status', 'pending')->count();
        $receivedRequests = PlayerAgentRequest::where('agent_id', $agentId)->where('status', 'received')->count();
        $approvedRequests = PlayerAgentRequest::where('agent_id', $agentId)->where('status', 'approved')->count();
        $recentRequests = PlayerAgentRequest::with('player')->where('agent_id', $agentId)->latest()->take(6)->get();

        $recentTransactionsList = $this->buildRecentTransactionsList($agentId, $agent ? $agent->id : null, $user ? $user->id : null);

        // 3 = Auto Show Pending
        $pendingWithdrawCount = ($pendingRequests + $receivedRequests) > 0 ? ($pendingRequests + $receivedRequests) : 0;

        return view('agent.home', compact(
            'user',
            'agent',
            'agentModel',
            'agentCode',
            'agentBalance',
            'commissionBalance',
            'todayCommission',
            'totalDepositBalance',
            'adminBalance',
            'totalBalance',
            'pendingRequests',
            'receivedRequests',
            'approvedRequests',
            'recentRequests',
            'recentTransactionsList',
            'pendingWithdrawCount'
        ));
    }

    /**
     * Build recent transactions list for live feed with full daily accuracy
     */
    private function buildRecentTransactionsList($agentId, $agentProfileId = null, $userId = null)
    {
        $agentIds = array_values(array_filter(array_unique([
            $agentId,
            $agentProfileId,
            $userId,
        ])));

        $requests = PlayerAgentRequest::with('player')
            ->whereIn('agent_id', $agentIds)
            ->latest()
            ->take(50)
            ->get();

        $agentTxns = AgentTransaction::whereIn('agent_id', $agentIds)
            ->latest()
            ->take(50)
            ->get();

        $combined = collect();

        foreach ($requests as $req) {
            $playerObj = $req->player;
            if (!$playerObj && $req->player_id) {
                $playerObj = Player::find($req->player_id);
            }

            $playerIdDisplay = $this->formatPlayerIdDisplay($playerObj ?? $req->player_id);
            $num = $req->request_number ? substr((string)$req->request_number, -3) : substr((string)$req->id, -3);

            $carbonDate = $req->created_at instanceof \Carbon\Carbon
                ? $req->created_at->copy()->setTimezone('Asia/Dhaka')
                : \Carbon\Carbon::parse($req->created_at, 'Asia/Dhaka');

            $dateKey = $carbonDate->format('Y-m-d');
            $dateGroup = $carbonDate->isToday()
                ? 'Today (' . $carbonDate->format('d M Y') . ')'
                : ($carbonDate->isYesterday()
                    ? 'Yesterday (' . $carbonDate->format('d M Y') . ')'
                    : $carbonDate->format('d M Y'));

            $isPending = in_array($req->status, ['pending', 'received']);

            $combined->push([
                'id' => 'req_' . $req->id,
                'number' => '№...' . str_pad($num, 3, '0', STR_PAD_LEFT),
                'player_id' => $playerIdDisplay,
                'amount' => '-' . number_format($req->amount, 2) . ' ৳',
                'raw_amount' => (float)$req->amount,
                'type' => 'withdraw_request',
                'status' => $req->status,
                'badge_label' => $isPending ? 'Pending Cashout' : ucfirst($req->status),
                'is_pending' => $isPending,
                'date_key' => $dateKey,
                'date_group' => $dateGroup,
                'formatted_date' => $carbonDate->format('d.m.Y / H:i:s'),
                'display_time' => $carbonDate->format('h:i A'),
                'created_at' => $carbonDate->timestamp,
            ]);
        }

        foreach ($agentTxns as $tx) {
            $isSystem = $tx->isSystemAdjustment();
            $isComm = $tx->isCommissionConversion();

            if ($isSystem) {
                $type = 'admin_adjustment';
                $badgeLabel = 'Admin Adjustment';
                $playerIdDisplay = 'Admin Adjustment';
            } elseif ($isComm) {
                $type = 'commission';
                $badgeLabel = 'Commission';
                $playerIdDisplay = 'Commission Payout';
            } else {
                $type = $tx->type;
                $badgeLabel = $tx->type === 'deposit' ? 'Top-Up' : 'Cashout';
                $playerIdDisplay = $tx->resolved_player_id ? ('ID ' . $tx->resolved_player_id) : $this->formatPlayerIdDisplay($tx->target_user_identifier);
            }

            $num = substr((string)$tx->id, -3);

            $carbonDate = $tx->created_at instanceof \Carbon\Carbon
                ? $tx->created_at->copy()->setTimezone('Asia/Dhaka')
                : \Carbon\Carbon::parse($tx->created_at, 'Asia/Dhaka');

            $dateKey = $carbonDate->format('Y-m-d');
            $dateGroup = $carbonDate->isToday()
                ? 'Today (' . $carbonDate->format('d M Y') . ')'
                : ($carbonDate->isYesterday()
                    ? 'Yesterday (' . $carbonDate->format('d M Y') . ')'
                    : $carbonDate->format('d M Y'));

            $combined->push([
                'id' => 'tx_' . $tx->id,
                'number' => '№...' . str_pad($num, 3, '0', STR_PAD_LEFT),
                'player_id' => $playerIdDisplay,
                'amount' => ($tx->type === 'deposit' ? '+' : '-') . number_format($tx->amount, 2) . ' ৳',
                'raw_amount' => (float)$tx->amount,
                'type' => $type,
                'status' => 'completed',
                'badge_label' => $badgeLabel,
                'is_pending' => false,
                'date_key' => $dateKey,
                'date_group' => $dateGroup,
                'formatted_date' => $carbonDate->format('d.m.Y / H:i:s'),
                'display_time' => $carbonDate->format('h:i A'),
                'created_at' => $carbonDate->timestamp,
            ]);
        }

        // Sort chronologically descending (newest first)
        $sorted = $combined->sortByDesc('created_at')->values();

        // Calculate daily sums to attach to each date group
        $dayTotals = [];
        $dayCounts = [];
        foreach ($sorted as $item) {
            $dk = $item['date_key'];
            if (!isset($dayTotals[$dk])) {
                $dayTotals[$dk] = 0;
                $dayCounts[$dk] = 0;
            }
            $dayTotals[$dk] += $item['raw_amount'];
            $dayCounts[$dk] += 1;
        }

        return $sorted->map(function($item) use ($dayTotals, $dayCounts) {
            $dk = $item['date_key'];
            $item['daily_summary'] = '৳ ' . number_format($dayTotals[$dk] ?? 0, 2) . ' (' . ($dayCounts[$dk] ?? 0) . ' txns)';
            return $item;
        })->values();
    }

    /**
     * Helper to format player ID cleanly as ID Lak0172
     */
    private function formatPlayerIdDisplay($playerIdOrUser)
    {
        if (!$playerIdOrUser) {
            return '';
        }

        if (is_string($playerIdOrUser)) {
            $lower = strtolower($playerIdOrUser);
            if (str_contains($lower, 'admin') || str_contains($lower, 'adjustment') || str_contains($lower, 'system')) {
                return 'Admin Adjustment';
            }
            if (str_contains($lower, 'commission')) {
                return 'Commission Payout';
            }
        }

        if (is_object($playerIdOrUser)) {
            if (!empty($playerIdOrUser->player_id)) {
                $pid = trim($playerIdOrUser->player_id);
                $pid = preg_replace('/^ID[:\s]*/i', '', $pid);
                $pid = preg_replace('/^LAK[-_]?(?=Lak)/i', '', $pid);
                return "ID {$pid}";
            }
            $numId = $playerIdOrUser->id ?? null;
            return $numId ? ('ID Lak' . str_pad($numId, 4, '0', STR_PAD_LEFT)) : '';
        }

        if (is_numeric($playerIdOrUser)) {
            return 'ID Lak' . str_pad($playerIdOrUser, 4, '0', STR_PAD_LEFT);
        }

        $str = trim((string)$playerIdOrUser);
        $str = preg_replace('/^ID[:\s]*/i', '', $str);
        $str = preg_replace('/^LAK[-_]?(?=Lak)/i', '', $str);

        if (preg_match('/^Lak\d+/i', $str)) {
            return "ID " . ucfirst(strtolower(substr($str, 0, 3))) . substr($str, 3);
        }

        if (str_starts_with(strtoupper($str), 'LAK-')) {
            $num = preg_replace('/^LAK[-_]?/i', '', $str);
            return 'ID Lak' . str_pad($num, 4, '0', STR_PAD_LEFT);
        }

        $found = Player::where('username', $str)->orWhere('phone', $str)->orWhere('player_id', $str)->first();
        if ($found && !empty($found->player_id)) {
            $pid = preg_replace('/^LAK[-_]?(?=Lak)/i', '', $found->player_id);
            return "ID {$pid}";
        }

        if ($found) {
            return 'ID Lak' . str_pad($found->id, 4, '0', STR_PAD_LEFT);
        }

        return "ID {$str}";
    }

    /**
     * AJAX endpoint for live updating recent transactions & metrics on agent home
     */
    public function getLiveRecentTransactions(Request $request)
    {
        [$user, $agent, $agentModel] = $this->resolveAgentContext();

        if (!$user && !$agentModel) {
            return response()->json(['success' => false, 'message' => 'Unauthorized'], 401);
        }

        $agentId = $agentModel ? $agentModel->id : ($agent ? $agent->id : 0);
        $agentProfileId = $agent ? $agent->id : ($agentModel ? $agentModel->id : null);

        $agentBalance = $agentModel ? (float) $agentModel->balance : ($user->wallet->agent_balance ?? 0.0);
        $commissionBalance = $agentModel ? (float) $agentModel->commission_balance : ($user->wallet->agent_commission_balance ?? 0.0);
        $todayCommission = $this->calculateTodayCommission($user, $agent, $agentModel);

        $totalDepositBalance = (float) AgentDeposit::where('agent_id', $agentId)->where('status', 'approved')->sum('amount');
        $adminBalance = (float) ($agentModel ? ($agentModel->admin_balance ?? $agentModel->balance) : ($user->wallet->agent_balance ?? 0.0));
        $totalBalance = $agentModel
            ? ($agentModel->admin_balance !== null ? round((float) $agentModel->admin_balance + $totalDepositBalance, 2) : (float) $agentModel->balance)
            : (float) ($user->wallet->agent_balance ?? 0.0);

        $pendingRequests = PlayerAgentRequest::where('agent_id', $agentId)->where('status', 'pending')->count();
        $receivedRequests = PlayerAgentRequest::where('agent_id', $agentId)->where('status', 'received')->count();
        $pendingWithdrawCount = ($pendingRequests + $receivedRequests) > 0 ? ($pendingRequests + $receivedRequests) : 0;

        $recentTransactions = $this->buildRecentTransactionsList($agentId, $agentProfileId, $user ? $user->id : null);

        return response()->json([
            'success' => true,
            'recent_transactions' => $recentTransactions,
            'agent_balance' => $agentBalance,
            'formatted_agent_balance' => number_format($agentBalance, 2, '.', ' '),
            'commission_balance' => $commissionBalance,
            'formatted_commission_balance' => number_format($commissionBalance, 2, '.', ' '),
            'today_commission' => $todayCommission,
            'formatted_today_commission' => number_format($todayCommission, 2, '.', ' '),
            'total_balance' => $totalBalance,
            'formatted_total_balance' => number_format($totalBalance, 2, '.', ' '),
            'pending_withdraw_count' => $pendingWithdrawCount,
        ]);
    }

    /**
     * Complete Agent Dashboard
     */
    public function dashboard()
    {
        [$user, $agent, $agentModel] = $this->resolveAgentContext();

        if (!$user && !$agentModel) {
            return redirect()->route('agent.login')->with('error', 'Please login with an Agent account.');
        }

        $agentId = $agentModel ? $agentModel->id : ($agent ? $agent->id : 0);

        // Commission metrics - Count strictly Player Top-Up and Player Withdraw commissions
        $profileId = $agent ? $agent->id : null;
        $agentModelId = $agentModel ? $agentModel->id : null;

        $playerCommQuery = AgentTransaction::where(function($q) use ($profileId, $agentModelId) {
            if ($profileId) {
                $q->orWhere('agent_id', $profileId);
            }
            if ($agentModelId) {
                $q->orWhere('agent_id', $agentModelId);
            }
        })
        ->whereIn('type', ['deposit', 'withdraw'])
        ->where('target_user_identifier', 'not like', 'Daily Commission Conversion%')
        ->where('target_user_identifier', 'not like', 'Admin Balance Adjustment%')
        ->where('target_user_identifier', 'not like', 'Agent Deposit%');

        $transactions = $agent ? $agent->transactions()->latest()->paginate(15) : collect();
        $totalCommission = (float) (clone $playerCommQuery)->sum('commission');
        $todayCommission = $this->calculateTodayCommission($user, $agent, $agentModel);
        $weeklyCommission = (float) (clone $playerCommQuery)->whereBetween('created_at', [\App\Helpers\DateHelper::getBdDaysRange(7)[0], now()])->sum('commission');
        $monthlyCommission = (float) (clone $playerCommQuery)->whereBetween('created_at', [\App\Helpers\DateHelper::getBdThisMonthRange()[0], now()])->sum('commission');

        $playersCount = Player::count();
        $totalDepositProcessed = $agent ? (float) $agent->transactions()->where('type', 'deposit')->sum('amount') : 0.0;
        $totalWithdrawProcessed = $agent ? (float) $agent->transactions()->where('type', 'withdraw')->sum('amount') : 0.0;

        // Player-to-Agent request metrics
        $pendingRequests = PlayerAgentRequest::where('agent_id', $agentId)->where('status', 'pending')->count();
        $receivedRequests = PlayerAgentRequest::where('agent_id', $agentId)->where('status', 'received')->count();
        $approvedRequests = PlayerAgentRequest::where('agent_id', $agentId)->where('status', 'approved')->count();
        $rejectedRequests = PlayerAgentRequest::where('agent_id', $agentId)->where('status', 'rejected')->count();
        $totalApprovedAmount = PlayerAgentRequest::where('agent_id', $agentId)->where('status', 'approved')->sum('amount');
        $recentRequests = PlayerAgentRequest::with('player')->where('agent_id', $agentId)->latest()->take(6)->get();

        // Balances
        $agentBalance = $agentModel ? (float) $agentModel->balance : ($user->wallet->agent_balance ?? 0.0);
        $commissionBalance = $agentModel ? (float) $agentModel->commission_balance : ($user->wallet->agent_commission_balance ?? 0.0);

        // Agent Deposit data
        $agentDeposits = AgentDeposit::where('agent_id', $agentId)->latest()->take(5)->get();
        $paymentMethods = AgentPaymentMethod::where('is_active', true)->orderBy('sort_order')->get();

        return view('agent.dashboard', compact(
            'user',
            'agent',
            'agentModel',
            'transactions',
            'totalCommission',
            'todayCommission',
            'weeklyCommission',
            'monthlyCommission',
            'playersCount',
            'totalDepositProcessed',
            'totalWithdrawProcessed',
            'pendingRequests',
            'receivedRequests',
            'approvedRequests',
            'rejectedRequests',
            'totalApprovedAmount',
            'recentRequests',
            'agentBalance',
            'commissionBalance',
            'agentDeposits',
            'paymentMethods'
        ));
    }

    /**
     * Agent Deposit Page (View payment methods and past deposit requests)
     */
    public function deposit()
    {
        [$user, $agentProfile, $agentModel] = $this->resolveAgentContext();

        if (!$agentModel && !$user) {
            return redirect()->route('agent.login')->with('error', 'Please login with an Agent account.');
        }

        $agentId = $agentModel ? $agentModel->id : ($user->id ?? 0);
        $agentBalance = $agentModel ? (float) $agentModel->balance : ($user->wallet->agent_balance ?? 0.0);
        $commissionBalance = $agentModel ? (float) $agentModel->commission_balance : ($user->wallet->agent_commission_balance ?? 0.0);

        $paymentMethods = AgentPaymentMethod::where('is_active', true)->orderBy('sort_order')->get();
        $deposits = AgentDeposit::with('paymentMethod')
            ->where('agent_id', $agentId)
            ->latest()
            ->paginate(10);

        return view('agent.deposit', compact('user', 'agentProfile', 'agentModel', 'agentBalance', 'commissionBalance', 'paymentMethods', 'deposits'));
    }

    /**
     * Submit Agent Deposit Request
     */
    public function storeDeposit(Request $request)
    {
        [$user, $agentProfile, $agentModel] = $this->resolveAgentContext();

        if (!$agentModel) {
            return redirect()->route('agent.login')->with('error', 'Please login to submit deposit.');
        }

        $request->validate([
            'agent_payment_method_id' => 'required|exists:agent_payment_methods,id',
            'amount' => 'required|numeric|min:10',
            'transaction_id' => 'required|string|max:100',
            'sender_number' => 'nullable|string|max:100',
            'screenshot' => 'nullable|image|mimes:jpeg,png,jpg,webp|max:5120',
        ]);

        $paymentMethod = AgentPaymentMethod::findOrFail($request->agent_payment_method_id);
        if (!$paymentMethod->is_active) {
            return redirect()->back()->with('error', 'The selected payment method is currently unavailable.');
        }

        $amount = (float) $request->amount;
        if ($amount < $paymentMethod->min_amount) {
            return redirect()->back()->with('error', "Minimum deposit amount for {$paymentMethod->name} is ৳" . number_format($paymentMethod->min_amount, 2));
        }
        if ($paymentMethod->max_amount > 0 && $amount > $paymentMethod->max_amount) {
            return redirect()->back()->with('error', "Maximum deposit amount for {$paymentMethod->name} is ৳" . number_format($paymentMethod->max_amount, 2));
        }

        // Handle Screenshot Upload
        $screenshotPath = null;
        if ($request->hasFile('screenshot')) {
            $file = $request->file('screenshot');
            $filename = 'agent_dep_' . time() . '_' . uniqid() . '.' . \App\Support\SafeUpload::imageExtension($file);
            $destinationPath = public_path('uploads' . DIRECTORY_SEPARATOR . 'agent_deposits');
            File::ensureDirectoryExists($destinationPath);
            try {
                $file->move($destinationPath, $filename);
            } catch (\Exception $e) {
                @copy($file->getRealPath(), $destinationPath . DIRECTORY_SEPARATOR . $filename);
            }
            $screenshotPath = 'uploads/agent_deposits/' . $filename;
        }

        $depositNumber = 'AGDEP-' . date('Ymd') . '-' . strtoupper(substr(md5(uniqid(mt_rand(), true)), 0, 6));

        $deposit = AgentDeposit::create([
            'deposit_number' => $depositNumber,
            'agent_id' => $agentModel->id,
            'agent_payment_method_id' => $paymentMethod->id,
            'amount' => $amount,
            'payment_method_name' => $paymentMethod->name,
            'sender_number' => $request->sender_number,
            'transaction_id' => trim($request->transaction_id),
            'payment_screenshot' => $screenshotPath,
            'status' => 'pending',
        ]);

        ActivityLog::log(
            'Deposit Requested',
            "Agent {$agentModel->username} ({$agentModel->code}) submitted Deposit Request #{$depositNumber} of ৳" . number_format($amount, 2) . " via {$paymentMethod->name}. TrxID: {$deposit->transaction_id}.",
            'agent',
            $agentModel->id,
            $agentModel->name
        );

        return redirect()->back()->with('success', "Deposit request #{$depositNumber} of ৳" . number_format($amount, 2) . " submitted successfully! Status: Pending admin verification.");
    }

    /**
     * Helper to resolve Player and User models by any identifier:
     * - Username (strict or case-insensitive)
     * - Phone number
     * - Email
     * - Player ID string: 'LAK-00004', 'LAK-000004', 'ID LAK-00004', 'LAK00004'
     * - Numeric ID (#4, 4) from either users or players table
     *
     * @param string $targetInput
     * @return array [Player|null, User|null]
     */
    private function resolveTargetPlayerAndUser(string $targetInput): array
    {
        $raw = trim($targetInput);
        if (empty($raw)) {
            return [null, null];
        }

        // 1. Direct match by exact username, phone, email, or player_id in Player model
        $targetPlayer = Player::where('username', $raw)
            ->orWhere('phone', $raw)
            ->orWhere('email', $raw)
            ->orWhere('player_id', $raw)
            ->first();

        // 2. Normalized ID matching (handles LAK-00004, LAK-000004, ID LAK-00004, #4, 4)
        if (!$targetPlayer) {
            $cleaned = preg_replace('/^(ID[:\s]*|#)/i', '', $raw);
            $cleaned = trim($cleaned);
            $numericString = preg_replace('/^LAK[-_]?/i', '', $cleaned);
            $numericString = trim($numericString);
            $cleanId = ltrim($numericString, '0');

            if ($cleanId !== '' && is_numeric($cleanId) && (int)$cleanId > 0) {
                $numId = (int)$cleanId;
                $pad4 = 'Lak' . str_pad($numId, 4, '0', STR_PAD_LEFT);
                $pad4Upper = 'LAK' . str_pad($numId, 4, '0', STR_PAD_LEFT);
                $pad4Hyphen = 'LAK-' . str_pad($numId, 4, '0', STR_PAD_LEFT);
                $pad5 = 'LAK-' . str_pad($numId, 5, '0', STR_PAD_LEFT);
                $pad6 = 'LAK-' . str_pad($numId, 6, '0', STR_PAD_LEFT);

                $targetPlayer = Player::where('id', $numId)
                    ->orWhere('player_id', $pad4)
                    ->orWhere('player_id', $pad4Upper)
                    ->orWhere('player_id', $pad4Hyphen)
                    ->orWhere('player_id', $pad5)
                    ->orWhere('player_id', $pad6)
                    ->orWhere('player_id', $raw)
                    ->first();
            }
        }

        if (!$targetPlayer) {
            return [null, null];
        }

        return [$targetPlayer, $targetPlayer];
    }

    /**
     * AJAX: Real-time Player Verification for Agent Top-Up
     */
    public function verifyPlayer(Request $request)
    {
        [$user, $agentProfile, $agentModel] = $this->resolveAgentContext();

        if (!$user && !$agentModel) {
            return response()->json([
                'success' => false,
                'message' => 'Unauthorized action. Please login as agent.',
            ], 401);
        }

        $targetInput = trim($request->input('target_user', ''));
        if (empty($targetInput)) {
            return response()->json([
                'success' => false,
                'message' => 'অনুগ্রহ করে প্লেয়ারের ইউজারনেম, ফোন বা আইডি লিখুন।',
            ], 422);
        }

        [$targetPlayer, $targetUser] = $this->resolveTargetPlayerAndUser($targetInput);

        if (!$targetPlayer) {
            return response()->json([
                'success' => false,
                'message' => 'কোনো প্লেয়ার একাউন্ট পাওয়া যায়নি! অনুগ্রহ করে সঠিক ইউজারনেম, ফোন বা প্লেয়ার আইডি (যেমন: LAK-00004) দিন।',
            ], 404);
        }

        // Resolve user wallet
        $balance = (float)($targetUser && $targetUser->wallet ? $targetUser->wallet->balance : $targetPlayer->balance);

        $phone = $targetPlayer->phone ?: ($targetUser ? $targetUser->phone : '');
        $maskedPhone = '';
        if (!empty($phone) && strlen($phone) >= 11) {
            $maskedPhone = substr($phone, 0, 3) . '****' . substr($phone, -4);
        } else {
            $maskedPhone = $phone ?: 'N/A';
        }

        $formattedLakId = ($targetPlayer && $targetPlayer->player_id)
            ? $targetPlayer->player_id
            : (($targetUser && $targetUser->player_id)
                ? $targetUser->player_id
                : ('Lak' . str_pad($targetPlayer->id ?? $targetUser->id, 4, '0', STR_PAD_LEFT)));

        return response()->json([
            'success' => true,
            'message' => 'প্লেয়ার যাচাইকরণ সম্পন্ন হয়েছে!',
            'player' => [
                'id' => $targetPlayer->id,
                'player_id' => $formattedLakId,
                'name' => $targetPlayer->name ?: ($targetUser ? $targetUser->name : $targetPlayer->username),
                'username' => $targetPlayer->username,
                'phone' => $phone,
                'masked_phone' => $maskedPhone,
                'balance' => number_format($balance, 2),
                'raw_balance' => $balance,
                'status' => $targetPlayer->status ?? 'active',
            ],
        ]);
    }

    /**
     * Process Instant Player Top-Up
     * (Deducts from Agent Main Balance, Adds Commission to Agent Commission Balance)
     * Enforces:
     * 1. Strict anti-duplicate protection (Atomic cache lock + recent duplicate transaction rejection)
     * 2. Strict user isolation (Verified username check + row-level lockForUpdate)
     * 3. Strict amount limit (Exact amount added, no extra balance, min/max & agent balance bounds)
     */
    public function processTransaction(Request $request)
    {
        [$user, $agentProfile, $agentModel] = $this->resolveAgentContext();

        $respondError = function ($message, $statusCode = 422) use ($request) {
            if ($request->expectsJson() || $request->ajax() || $request->isJson()) {
                return response()->json([
                    'success' => false,
                    'message' => $message,
                ], $statusCode);
            }
            return redirect()->back()->with('error', $message);
        };

        if (!$user && !$agentModel) {
            return $respondError('অননুমোদিত অ্যাকশন। অনুগ্রহ করে পুনরায় লগইন করুন।', 401);
        }

        $request->validate([
            'type' => 'required|in:deposit,withdraw',
            'amount' => 'required|numeric|min:1',
            'target_user' => 'required|string',
        ]);

        $amount = round((float) $request->amount, 2);
        if ($amount <= 0 || !is_finite($amount) || is_nan($amount)) {
            return $respondError('অবৈধ টাকার পরিমাণ (Invalid amount)।');
        }

        // Direct cashout lets an agent deduct any player's balance without the player's consent.
        // Disabled unless an admin explicitly enables it; players use the agent withdraw request flow instead.
        if ($request->type === 'withdraw' && \App\Models\Setting::get('agent_direct_cashout_enabled', '0') !== '1') {
            return $respondError('সরাসরি এজেন্ট ক্যাশআউট বন্ধ রয়েছে। প্লেয়ারকে উইথড্র পেজ থেকে এজেন্ট উইথড্র রিকোয়েস্ট পাঠাতে বলুন। (Direct agent cashout is disabled.)', 403);
        }

        $targetInput = trim($request->target_user);

        // 1. Resolve Player & User using unified resolver
        [$targetPlayerModel, $targetUser] = $this->resolveTargetPlayerAndUser($targetInput);

        // Strict Safety Barrier: Under no circumstances should any untargeted account be touched
        if (!$targetPlayerModel || !$targetUser) {
            return $respondError('নির্দিষ্ট প্লেয়ার একাউন্ট খুঁজে পাওয়া যায়নি (Player not found)। ব্যালেন্স পরিবর্তন সম্পূর্ণ বন্ধ রাখা হলো।', 404);
        }

        // Cross-verify with verified username if submitted from UI to ensure no user mismatch
        $verifiedUsername = trim($request->input('verified_username', ''));
        if (!empty($verifiedUsername) && strtolower($verifiedUsername) !== strtolower($targetUser->username)) {
            if (!$targetPlayerModel || strtolower($verifiedUsername) !== strtolower($targetPlayerModel->username)) {
                return $respondError('যাচাইকৃত প্লেয়ারের তথ্যে অমিল রয়েছে। দয়া করে প্লেয়ার পুনরায় ভেরিফাই করুন।');
            }
        }

        // Prevent top-up to non-player accounts (admin, super-admin, agent)
        if (
            $targetUser->user_type === 'admin' || 
            $targetUser->user_type === 'agent' || 
            $targetUser->role === 'agent' || 
            $targetUser->role === 'admin' ||
            $targetUser->username === 'admin'
        ) {
            return $respondError('শুধুমাত্র সাধারণ প্লেয়ার অ্যাকাউন্টে টপ-আপ করা যাবে। অ্যাডমিন বা এজেন্ট অ্যাকাউন্টে টপ-আপ নিষিদ্ধ।');
        }

        // 2. Anti-Duplicate Lock (Atomic Cache Lock per agent & target player)
        $agentIdentifier = $agentModel ? "agt_{$agentModel->id}" : ($user ? "usr_{$user->id}" : "agent");
        $lockKey = "topup_lock_{$agentIdentifier}_{$targetUser->id}";

        $lock = Cache::lock($lockKey, 6); // 6 seconds atomic lock
        if (!$lock->get()) {
            return $respondError('একটি টপ-আপ অনুরোধ বর্তমানে প্রক্রিয়াধীন রয়েছে। ডুপ্লিকেট এন্ট্রি রোধে অনুগ্রহ করে কয়েক সেকেন্ড অপেক্ষা করুন।');
        }

        // Check if identical transaction was created in the last 4 seconds
        $recentDuplicate = Transaction::where('user_id', $targetUser->id)
            ->where('type', $request->type)
            ->where('amount', $amount)
            ->where('created_at', '>=', now()->subSeconds(4))
            ->exists();

        if ($recentDuplicate) {
            optional($lock)->release();
            return $respondError('সতর্কতা: একই প্লেয়ারের জন্য মাত্র কয়েক সেকেন্ড আগে এই পরিমাণের একটি লেনদেন সম্পন্ন হয়েছে। ডুপ্লিকেট লেনদেন বাতিল করা হলো।');
        }

        if (\Illuminate\Support\Facades\Schema::hasTable('wallets') && !$targetUser->wallet) {
            Wallet::create(['user_id' => $targetUser->id, 'balance' => 0.00]);
        }

        // Validate Agent Main Balance & Top-Up Limits for Player Top-Up
        $currentAgentBal = $agentModel ? (float) $agentModel->balance : (float) ($user->wallet->agent_balance ?? 0.0);

        if ($request->type === 'deposit') {
            $minTopUp = (float) Setting::get('player_topup_min_amount', 50.00);
            $maxTopUp = (float) Setting::get('player_topup_max_amount', 50000.00);

            if ($amount < $minTopUp) {
                optional($lock)->release();
                return $respondError("টপ-আপের পরিমাণ সর্বনিম্ন ৳" . number_format($minTopUp, 2) . " হতে হবে।");
            }
            if ($amount > $maxTopUp) {
                optional($lock)->release();
                return $respondError("টপ-আপের পরিমাণ সর্বোচ্চ ৳" . number_format($maxTopUp, 2) . " এর বেশি হতে পারবে না।");
            }

            if ($currentAgentBal < $amount) {
                optional($lock)->release();
                return $respondError("এজেন্ট মেইন ব্যালেন্স অপর্যাপ্ত! আপনার বর্তমান ব্যালেন্স ৳" . number_format($currentAgentBal, 2) . ", কিন্তু টপ-আপের জন্য ৳" . number_format($amount, 2) . " প্রয়োজন।");
            }
        } else {
            $targetBal = (float)($targetPlayerModel ? $targetPlayerModel->balance : ($targetUser->wallet ? $targetUser->wallet->balance : 0.00));
            if ($targetBal < $amount) {
                optional($lock)->release();
                return $respondError('প্লেয়ারের মেইন ওয়ালেটে পর্যাপ্ত ব্যালেন্স নেই।');
            }
        }

        DB::beginTransaction();
        try {
            // Determine Top-Up Commission Rate (Priority: Explicit Agent-Specific including 0% -> Global setting -> Default fallback)
            $commRate = ($agentModel && $agentModel->commission_rate !== null)
                ? max(0.0, (float) $agentModel->commission_rate)
                : (($agentProfile && $agentProfile->commission_rate !== null) ? max(0.0, (float) $agentProfile->commission_rate) : null);

            if ($commRate === null) {
                $commRate = (float) Setting::get('agent_topup_commission_rate', Setting::get('agent_commission_rate', 5.0));
                if ($commRate < 0) {
                    $commRate = 5.0;
                }
            }

            $commission = round(($amount * $commRate) / 100, 2);

            // Pessimistic Row Locking for Target User, Wallet & Player
            $lockedWallet = \Illuminate\Support\Facades\Schema::hasTable('wallets') 
                ? Wallet::where('user_id', $targetUser->id)->lockForUpdate()->first() 
                : null;
            $lockedPlayer = Player::where('id', $targetPlayerModel->id)->lockForUpdate()->first();
            $lockedTargetUser = $lockedPlayer;

            if ($request->type === 'deposit') {
                // Deduct from Agent Main Balance with row lock
                if ($agentModel) {
                    $lockedAgent = Agent::where('id', $agentModel->id)->lockForUpdate()->first();
                    if ((float)$lockedAgent->balance < $amount) {
                        throw new \Exception('এজেন্ট মেইন ব্যালেন্স অপর্যাপ্ত (লেনদেন বাতিল)।');
                    }
                    $lockedAgent->balance = round($lockedAgent->balance - $amount, 2);
                    $lockedAgent->commission_balance = round($lockedAgent->commission_balance + $commission, 2);
                    $lockedAgent->save();
                }

                if ($user && \Illuminate\Support\Facades\Schema::hasTable('wallets') && $user->wallet) {
                    $lockedUserWallet = Wallet::where('id', $user->wallet->id)->lockForUpdate()->first();
                    if ($lockedUserWallet) {
                        if ((float)$lockedUserWallet->agent_balance < $amount && !$agentModel) {
                            throw new \Exception('এজেন্ট ওয়ালেট ব্যালেন্স অপর্যাপ্ত।');
                        }
                        $lockedUserWallet->agent_balance = max(0, round($lockedUserWallet->agent_balance - $amount, 2));
                        $lockedUserWallet->agent_commission_balance = round($lockedUserWallet->agent_commission_balance + $commission, 2);
                        $lockedUserWallet->save();
                    }
                }

                if ($agentProfile) {
                    $agentProfile->commission_balance = round($agentProfile->commission_balance + $commission, 2);
                    $agentProfile->save();
                }

                // Fetch bonus % and turnover multiplier from site settings
                $bonusPercentage = (float) Setting::get('deposit_bonus_percentage', 0.00);
                $turnoverMultiplier = (float) Setting::get('deposit_turnover_multiplier', 1.00);

                $bonusAmount = round(($amount * $bonusPercentage) / 100, 2);
                $turnoverRequired = round($amount * $turnoverMultiplier, 2);
                $totalCreditAmount = round($amount + $bonusAmount, 2);

                if ($lockedPlayer) {
                    $lockedPlayer->balance = round($lockedPlayer->balance + $totalCreditAmount, 2);
                    $lockedPlayer->total_deposited = round(((float)($lockedPlayer->total_deposited ?? 0.00)) + $amount, 2);
                    $lockedPlayer->addNonWithdrawableFunds($totalCreditAmount);
                    $lockedPlayer->save();
                }

                $uniqueRef = 'AGDEP-' . strtoupper(Str::random(10)) . '-' . time();

                Transaction::create([
                    'user_id' => $lockedTargetUser->id,
                    'player_id' => $lockedPlayer->id,
                    'type' => 'deposit',
                    'amount' => $amount,
                    'balance_after' => round(($lockedPlayer ? $lockedPlayer->balance : ($lockedWallet ? $lockedWallet->balance : 0.00)) - $bonusAmount, 2),
                    'description' => "Agent Top-up via (" . ($agentModel->code ?? $agentProfile->agent_code ?? 'Agent') . ")",
                    'reference_id' => $uniqueRef,
                    'status' => 'completed',
                ]);

                if ($bonusAmount > 0) {
                    Transaction::create([
                        'user_id' => $lockedTargetUser->id,
                        'player_id' => $lockedPlayer->id,
                        'type' => 'bonus',
                        'amount' => $bonusAmount,
                        'balance_after' => $lockedPlayer ? $lockedPlayer->balance : ($lockedWallet ? $lockedWallet->balance : 0.00),
                        'description' => "Deposit Bonus ({$bonusPercentage}%) for Agent Top-up",
                        'reference_id' => 'BONUS-' . $uniqueRef,
                        'status' => 'completed',
                    ]);
                }

                // STRICT ENFORCEMENT: Agent Top-ups NEVER generate any referral commission.
                $topupMsg = "Your wallet has been topped up with {$amount} BDT by Agent " . ($agentModel->code ?? $agentProfile->agent_code ?? 'Agent') . ".";
                if ($bonusAmount > 0) {
                    $topupMsg .= " Bonus: ৳{$bonusAmount} ({$bonusPercentage}%) added to Main Balance. Total: ৳{$totalCreditAmount}.";
                }
                if ($turnoverRequired > 0) {
                    $topupMsg .= " Wagering turnover requirement: ৳{$turnoverRequired}.";
                }

                Notification::create([
                    'user_id' => $lockedTargetUser->id,
                    'title' => 'Agent Deposit Credited',
                    'message' => $topupMsg,
                    'type' => 'deposit',
                ]);
            } else {
                // Direct player cashout via agent
                $playerCurrentBal = (float)($lockedPlayer ? $lockedPlayer->balance : ($lockedWallet ? $lockedWallet->balance : 0.00));
                if ($playerCurrentBal < $amount) {
                    throw new \Exception('প্লেয়ারের মেইন ওয়ালেটে পর্যাপ্ত ব্যালেন্স নেই।');
                }

                if ($lockedPlayer) {
                    $lockedPlayer->balance = max(0, round($lockedPlayer->balance - $amount, 2));
                    $lockedPlayer->total_withdrawn = round(((float)($lockedPlayer->total_withdrawn ?? 0.00)) + $amount, 2);
                    if ((float)$lockedPlayer->non_withdrawable_balance > (float)$lockedPlayer->balance) {
                        $lockedPlayer->non_withdrawable_balance = (float)$lockedPlayer->balance;
                        $lockedPlayer->required_turnover = $lockedPlayer->non_withdrawable_balance;
                    }
                    if ((float)($lockedPlayer->bet_win_balance ?? 0) > (float)$lockedPlayer->balance) {
                        $lockedPlayer->bet_win_balance = (float)$lockedPlayer->balance;
                    }
                    $lockedPlayer->save();
                }

                if ($agentModel) {
                    $lockedAgent = Agent::where('id', $agentModel->id)->lockForUpdate()->first();
                    $lockedAgent->balance = round($lockedAgent->balance + $amount, 2);
                    $lockedAgent->commission_balance = round($lockedAgent->commission_balance + $commission, 2);
                    $lockedAgent->save();
                }

                if ($user && \Illuminate\Support\Facades\Schema::hasTable('wallets') && $user->wallet) {
                    $lockedUserWallet = Wallet::where('id', $user->wallet->id)->lockForUpdate()->first();
                    if ($lockedUserWallet) {
                        $lockedUserWallet->agent_balance = round($lockedUserWallet->agent_balance + $amount, 2);
                        $lockedUserWallet->agent_commission_balance = round($lockedUserWallet->agent_commission_balance + $commission, 2);
                        $lockedUserWallet->save();
                    }
                }

                $uniqueRef = 'AGWD-' . strtoupper(Str::random(10)) . '-' . time();

                Transaction::create([
                    'user_id' => $lockedTargetUser->id,
                    'player_id' => $lockedPlayer->id,
                    'type' => 'withdrawal',
                    'amount' => $amount,
                    'balance_after' => $lockedPlayer ? $lockedPlayer->balance : ($lockedWallet ? $lockedWallet->balance : 0.00),
                    'description' => "Agent Cashout via (" . ($agentModel->code ?? $agentProfile->agent_code ?? 'Agent') . ")",
                    'reference_id' => $uniqueRef,
                    'status' => 'completed',
                ]);

                Notification::create([
                    'user_id' => $lockedTargetUser->id,
                    'title' => 'Agent Cashout Processed',
                    'message' => "An amount of {$amount} BDT was cashed out by Agent " . ($agentModel->code ?? $agentProfile->agent_code ?? 'Agent') . ".",
                    'type' => 'withdraw',
                ]);
            }

            // Log Agent Transaction record
            $agentTxnId = $agentModel ? $agentModel->id : ($agentProfile ? ($agentProfile->agent_id ?? $agentProfile->id) : 1);
            AgentTransaction::create([
                'agent_id' => $agentTxnId,
                'type' => $request->type,
                'amount' => $amount,
                'commission' => $commission,
                'target_user_identifier' => $lockedTargetUser->username,
            ]);

            DB::commit();
            $successMsg = "টপ-আপ সফলভাবে সম্পন্ন হয়েছে! প্লেয়ার অ্যাকাউন্টে ঠিক ৳" . number_format($amount, 2) . " যোগ হয়েছে এবং আপনার কমিশন ব্যালেন্সে ৳" . number_format($commission, 2) . " যুক্ত হয়েছে।";
            if ($request->expectsJson() || $request->ajax() || $request->isJson()) {
                return response()->json([
                    'success' => true,
                    'message' => $successMsg,
                    'amount' => $amount,
                    'commission' => $commission,
                ]);
            }
            return redirect()->back()->with('success', $successMsg);
        } catch (\Exception $e) {
            DB::rollBack();
            $errorMsg = 'লেনদেন সম্পন্ন হয়নি: ' . \App\Support\SafeError::message($e);
            if ($request->expectsJson() || $request->ajax() || $request->isJson()) {
                return response()->json([
                    'success' => false,
                    'message' => $errorMsg,
                ], 422);
            }
            return redirect()->back()->with('error', $errorMsg);
        } finally {
            optional($lock)->release();
        }
    }

    /**
     * Agent Processed Transactions History
     */
    public function transactions(Request $request)
    {
        [$user, $agentProfile, $agentModel] = $this->resolveAgentContext();

        if (!$user && !$agentModel) {
            return redirect()->route('agent.login')->with('error', 'Please login with an Agent account.');
        }

        $agentId = $agentProfile ? $agentProfile->id : ($agentModel ? $agentModel->id : 0);

        $query = AgentTransaction::where(function($q) use ($agentProfile, $agentModel) {
            if ($agentProfile) {
                $q->orWhere('agent_id', $agentProfile->id);
            }
            if ($agentModel) {
                $q->orWhere('agent_id', $agentModel->id);
            }
        })->latest();

        if ($request->filled('type')) {
            if ($request->type === 'deposit') {
                $query->where('type', 'deposit')
                    ->where('target_user_identifier', 'not like', 'Daily Commission Conversion%')
                    ->where('target_user_identifier', 'not like', 'Admin Balance Adjustment%')
                    ->where('target_user_identifier', 'not like', 'Agent Deposit%');
            } elseif ($request->type === 'withdraw') {
                $query->where('type', 'withdraw')
                    ->where('target_user_identifier', 'not like', 'Admin Balance Adjustment%');
            } elseif ($request->type === 'admin_adjustment') {
                $query->where(function($q) {
                    $q->where('target_user_identifier', 'like', 'Admin Balance Adjustment%')
                      ->orWhere('target_user_identifier', 'like', '%Adjustment%');
                });
            }
        }

        if ($request->filled('search')) {
            $search = trim($request->search);
            $query->where(function($q) use ($search) {
                $q->where('target_user_identifier', 'like', "%{$search}%")
                  ->orWhere('id', 'like', "%{$search}%");
            });
        }

        if ($request->filled('start_date') && $request->filled('end_date')) {
            $startDate = \Carbon\Carbon::parse($request->start_date . ' 00:00:00', 'Asia/Dhaka');
            $endDate = \Carbon\Carbon::parse($request->end_date . ' 23:59:59', 'Asia/Dhaka');
            $query->whereBetween('created_at', [$startDate, $endDate]);
        } elseif ($request->filled('date')) {
            if ($request->date === 'today') {
                $query->whereBetween('created_at', \App\Helpers\DateHelper::getBdTodayRange());
            } elseif ($request->date === 'week') {
                $query->whereBetween('created_at', \App\Helpers\DateHelper::getBdDaysRange(7));
            } elseif ($request->date === 'month') {
                $query->whereBetween('created_at', \App\Helpers\DateHelper::getBdThisMonthRange());
            }
        }

        // Dynamic Filtered Summary based on current active filters
        $topupFilteredQuery = (clone $query)->where('type', 'deposit')
            ->where('target_user_identifier', 'not like', 'Daily Commission Conversion%')
            ->where('target_user_identifier', 'not like', 'Admin Balance Adjustment%')
            ->where('target_user_identifier', 'not like', 'Agent Deposit%');

        $withdrawFilteredQuery = (clone $query)->where('type', 'withdraw')
            ->where('target_user_identifier', 'not like', 'Admin Balance Adjustment%');

        $topupAmount = (float) (clone $topupFilteredQuery)->sum('amount');
        $withdrawAmount = (float) (clone $withdrawFilteredQuery)->sum('amount');

        $filteredSummary = [
            'total_count'      => (clone $query)->count(),
            'total_amount'     => (float) (clone $query)->sum('amount'),
            'topup_count'      => (clone $topupFilteredQuery)->count(),
            'topup_amount'     => $topupAmount,
            'withdraw_count'   => (clone $withdrawFilteredQuery)->count(),
            'withdraw_amount'  => $withdrawAmount,
            'total_commission' => (float) (clone $query)->sum('commission'),
            'net_volume'       => (float) ($topupAmount - $withdrawAmount),
        ];

        $transactions = $query->paginate(20)->withQueryString();

        $baseStatsQuery = AgentTransaction::where(function($q) use ($agentProfile, $agentModel) {
            if ($agentProfile) {
                $q->orWhere('agent_id', $agentProfile->id);
            }
            if ($agentModel) {
                $q->orWhere('agent_id', $agentModel->id);
            }
        });

        $playerStatsQuery = (clone $baseStatsQuery)
            ->whereIn('type', ['deposit', 'withdraw'])
            ->where('target_user_identifier', 'not like', 'Daily Commission Conversion%')
            ->where('target_user_identifier', 'not like', 'Admin Balance Adjustment%')
            ->where('target_user_identifier', 'not like', 'Agent Deposit%');

        $totalDeposits = (float) (clone $baseStatsQuery)->where('type', 'deposit')->where('target_user_identifier', 'not like', 'Daily Commission Conversion%')->where('target_user_identifier', 'not like', 'Admin Balance Adjustment%')->where('target_user_identifier', 'not like', 'Agent Deposit%')->sum('amount');
        $totalWithdraws = (float) (clone $baseStatsQuery)->where('type', 'withdraw')->where('target_user_identifier', 'not like', 'Daily Commission Conversion%')->where('target_user_identifier', 'not like', 'Admin Balance Adjustment%')->where('target_user_identifier', 'not like', 'Agent Deposit%')->sum('amount');
        $totalCommission = (float) (clone $playerStatsQuery)->sum('commission');
        $todayCommission = $this->calculateTodayCommission($user, $agentProfile, $agentModel);

        $agentBalance = $agentModel ? (float) $agentModel->balance : ($user->wallet->agent_balance ?? 0.0);
        $commissionBalance = $agentModel ? (float) $agentModel->commission_balance : ($user->wallet->agent_commission_balance ?? 0.0);
        $commissionRate = ($agentModel && (float)$agentModel->commission_rate > 0) 
            ? $agentModel->commission_rate 
            : ($agentProfile->commission_rate ?? 5.0);

        return view('agent.transactions', compact(
            'user',
            'agentProfile',
            'agentModel',
            'transactions',
            'totalDeposits',
            'totalWithdraws',
            'totalCommission',
            'todayCommission',
            'agentBalance',
            'commissionBalance',
            'commissionRate',
            'filteredSummary'
        ));
    }

    /**
     * Managed / Referred Players List (Temporarily hidden from Agent Panel)
     */
     public function players(Request $request)
     {
         return redirect()->route('agent.home')->with('info', 'Refer Player feature is temporarily unavailable.');
     }

    /**
     * Player-to-Agent Withdrawal Request Management
     */
    public function requests(Request $request)
    {
        $agent = $this->getAgent();
        if (!$agent) {
            return redirect()->route('agent.login')->with('error', 'Please login to access request management.');
        }

        [$user, $agentProfile] = $this->resolveAgentContext();

        $query = PlayerAgentRequest::with('player')->where('agent_id', $agent->id)->latest();

        if ($request->filled('status') && $request->status !== 'all') {
            $query->where('status', $request->status);
        }

        if ($request->filled('search')) {
            $search = $request->search;
            $query->where(function($q) use ($search) {
                $q->where('request_number', 'like', "%{$search}%")
                  ->orWhereHas('player', function($pq) use ($search) {
                      $pq->where('username', 'like', "%{$search}%")
                        ->orWhere('name', 'like', "%{$search}%")
                        ->orWhere('phone', 'like', "%{$search}%");
                  });
            });
        }

        $requests = $query->paginate(15);

        $pendingCount = PlayerAgentRequest::where('agent_id', $agent->id)->where('status', 'pending')->count();
        $receivedCount = PlayerAgentRequest::where('agent_id', $agent->id)->where('status', 'received')->count();
        $approvedCount = PlayerAgentRequest::where('agent_id', $agent->id)->where('status', 'approved')->count();
        $rejectedCount = PlayerAgentRequest::where('agent_id', $agent->id)->where('status', 'rejected')->count();

        return view('agent.requests', compact('agent', 'user', 'requests', 'pendingCount', 'receivedCount', 'approvedCount', 'rejectedCount'));
    }

    /**
     * Agent Action: Receive Request (Changes status from pending to received)
     */
    public function receiveRequest($id)
    {
        $agent = $this->getAgent();
        if (!$agent) {
            return redirect()->route('agent.login')->with('error', 'Unauthorized.');
        }

        try {
            DB::transaction(function () use ($agent, $id) {
                $agentRequest = PlayerAgentRequest::where('id', $id)->lockForUpdate()->firstOrFail();

                $isOwner = ($agentRequest->agent_id == $agent->id);
                if (!$isOwner && $agentRequest->agent) {
                    $isOwner = ($agentRequest->agent->code === $agent->code || $agentRequest->agent->username === $agent->username);
                }
                if (!$isOwner) {
                    throw new \Exception('Unauthorized: This request does not belong to your agent account.');
                }

                if ($agentRequest->status !== 'pending') {
                    throw new \Exception('Request is not in pending status.');
                }

                $agentRequest->status = 'received';
                $agentRequest->received_at = now();
                $agentRequest->save();

                ActivityLog::log(
                    'Request Received',
                    "Agent {$agent->username} ({$agent->code}) received Request #{$agentRequest->request_number} from Player ID {$agentRequest->player_id}.",
                    'agent',
                    $agent->id,
                    $agent->name
                );
            });

            return redirect()->back()->with('success', 'Request status updated to Received. Player can no longer cancel this request.');
        } catch (\Exception $e) {
            return redirect()->back()->with('error', \App\Support\SafeError::message($e));
        }
    }

    /**
     * Agent Action: Approve Request (Completes transaction, Main Balance +, Commission Balance +)
     */
    public function approveRequest(Request $request, $id)
    {
        $agent = $this->getAgent();
        if (!$agent) {
            return redirect()->route('agent.login')->with('error', 'Unauthorized.');
        }

        try {
            DB::transaction(function () use ($agent, $id) {
                $agentRequest = PlayerAgentRequest::where('id', $id)->lockForUpdate()->firstOrFail();

                $isOwner = ($agentRequest->agent_id == $agent->id);
                if (!$isOwner && $agentRequest->agent) {
                    $isOwner = ($agentRequest->agent->code === $agent->code || $agentRequest->agent->username === $agent->username);
                }
                if (!$isOwner) {
                    throw new \Exception('Unauthorized: This request does not belong to your agent account.');
                }

                if (!in_array($agentRequest->status, ['pending', 'received'])) {
                    throw new \Exception('Only pending or received requests can be approved (Current status: ' . $agentRequest->status . ').');
                }

                // Lock Agent row for update
                $lockedAgent = Agent::where('id', $agent->id)->lockForUpdate()->first() ?? $agent;

                // Determine Withdrawal Commission Rate
                $agentProfile = $lockedAgent->profile ?? AgentProfile::where('agent_id', $lockedAgent->id)->first();
                $agentUser = null;

                $withdrawRate = ($lockedAgent->withdraw_commission_rate !== null)
                    ? max(0.0, (float) $lockedAgent->withdraw_commission_rate)
                    : (($agentProfile && $agentProfile->withdraw_commission_rate !== null) ? max(0.0, (float) $agentProfile->withdraw_commission_rate) : null);

                if ($withdrawRate === null) {
                    $withdrawRate = (float) Setting::get('agent_withdraw_commission_rate', Setting::get('agent_commission_rate', 2.0));
                    if ($withdrawRate < 0) {
                        $withdrawRate = 2.0;
                    }
                }

                $commission = round(($agentRequest->amount * $withdrawRate) / 100, 2);

                // 1. Credit Agent Main Balance with processed amount
                $lockedAgent->balance += $agentRequest->amount;
                // 2. Credit Agent Commission Balance with commission earned
                $lockedAgent->commission_balance += $commission;
                $lockedAgent->save();

                // Also sync with Agent User wallet if exists
                if ($agentUser && $agentUser->wallet) {
                    $agentUser->wallet->agent_balance += $agentRequest->amount;
                    $agentUser->wallet->agent_commission_balance += $commission;
                    $agentUser->wallet->save();
                }

                if ($agentProfile) {
                    $agentProfile->commission_balance += $commission;
                    $agentProfile->save();
                }

                // Strictly resolve target Player and User (Never attribute transaction history to the Agent!)
                $targetPlayer = Player::where('id', $agentRequest->player_id)->first() ?? $agentRequest->player;
                if (!$targetPlayer) {
                    throw new \Exception("Cannot approve request: Target player account (ID #{$agentRequest->player_id}) not found! Approval aborted safely.");
                }
                $targetUser = $targetPlayer;

                $agentRequest->commission_amount = $commission;
                $agentRequest->commission_rate = $withdrawRate;
                $agentRequest->status = 'approved';
                $agentRequest->processed_at = now();
                $agentRequest->save();

                // Log Agent Transaction record
                $agentTxnId = $lockedAgent->id ?? ($agentProfile ? ($agentProfile->agent_id ?? $agentProfile->id) : ($agent->id ?? 1));
                AgentTransaction::create([
                    'agent_id' => $agentTxnId,
                    'type' => 'withdraw',
                    'amount' => $agentRequest->amount,
                    'commission' => $commission,
                    'target_user_identifier' => $targetPlayer->username,
                ]);

                // Sync User Transaction record to completed state strictly for the TARGET PLAYER's User ID
                Transaction::updateOrCreate(
                    [
                        'user_id' => $targetUser->id,
                        'reference_id' => $agentRequest->request_number,
                    ],
                    [
                        'type' => 'withdrawal',
                        'amount' => $agentRequest->amount,
                        'balance_after' => $targetUser->wallet ? $targetUser->wallet->balance : $targetPlayer->balance,
                        'description' => "Agent Cashout Approved by Agent (" . ($lockedAgent->code ?? $agent->code ?? $agent->username ?? 'Agent') . ")",
                        'status' => 'completed',
                    ]
                );

                ActivityLog::log(
                    'Approved',
                    "Agent {$lockedAgent->username} approved Request #{$agentRequest->request_number} for ৳" . number_format($agentRequest->amount, 2) . ". Earned ৳" . number_format($commission, 2) . " commission ({$withdrawRate}%).",
                    'agent',
                    $lockedAgent->id,
                    $lockedAgent->name
                );
            });

            $updatedRequest = PlayerAgentRequest::find($id);
            if ($updatedRequest) {
                \App\Services\FirebaseService::sendAgentWithdrawStatusPushToPlayer($updatedRequest, 'approved');
            }

            return redirect()->back()->with('success', 'Request approved successfully! Processed amount added to Main Balance and commission credited to Commission Balance.');
        } catch (\Exception $e) {
            return redirect()->back()->with('error', \App\Support\SafeError::message($e));
        }
    }

    /**
     * Agent Action: Reject Request (Refunds amount to player balance atomically)
     */
    public function rejectRequest(Request $request, $id)
    {
        $agent = $this->getAgent();
        if (!$agent) {
            return redirect()->route('agent.login')->with('error', 'Unauthorized.');
        }

        $request->validate([
            'rejection_reason' => 'nullable|string|max:500',
        ]);

        try {
            DB::transaction(function () use ($agent, $id, $request) {
                $agentRequest = PlayerAgentRequest::where('id', $id)->lockForUpdate()->firstOrFail();

                $isOwner = ($agentRequest->agent_id == $agent->id);
                if (!$isOwner && $agentRequest->agent) {
                    $isOwner = ($agentRequest->agent->code === $agent->code || $agentRequest->agent->username === $agent->username);
                }
                if (!$isOwner) {
                    throw new \Exception('Unauthorized: This request does not belong to your agent account.');
                }

                if (!in_array($agentRequest->status, ['pending', 'received'])) {
                    throw new \Exception('Request cannot be rejected as it is already ' . $agentRequest->status);
                }

                // Strictly resolve target Player and User
                $player = Player::where('id', $agentRequest->player_id)->lockForUpdate()->first();
                if (!$player && $agentRequest->player) {
                    $player = Player::where('username', $agentRequest->player->username)->lockForUpdate()->first();
                }
                if (!$player) {
                    throw new \Exception("Cannot reject request: Target player account (ID #{$agentRequest->player_id}) not found! Refund aborted safely.");
                }

                // Atomically refund player balance exactly once
                $player->balance = round((float)$player->balance + (float)$agentRequest->amount, 2);
                $player->restoreBetWin((float)$agentRequest->amount);
                $player->non_withdrawable_balance = $player->getNonWithdrawableBalance();
                $player->save();

                $agentRequest->status = 'rejected';
                $agentRequest->rejection_reason = $request->rejection_reason ?? 'Rejected by Agent';
                $agentRequest->processed_at = now();
                $agentRequest->save();

                // Record Transaction so player's user history clearly shows the rejection refund
                Transaction::create([
                    'user_id' => $player->id,
                    'player_id' => $player->id,
                    'type' => 'refund',
                    'amount' => $agentRequest->amount,
                    'balance_after' => $player->balance,
                    'description' => "Agent Cashout Request #{$agentRequest->request_number} Rejected & Refunded",
                    'reference_id' => $agentRequest->request_number,
                    'status' => 'completed',
                ]);

                ActivityLog::log(
                    'Rejected',
                    "Agent {$agent->username} rejected Request #{$agentRequest->request_number}. Amount {$agentRequest->amount} BDT refunded to Player " . ($player->username ?? 'N/A') . ".",
                    'agent',
                    $agent->id,
                    $agent->name
                );
            });

            $updatedRequest = PlayerAgentRequest::find($id);
            if ($updatedRequest) {
                \App\Services\FirebaseService::sendAgentWithdrawStatusPushToPlayer($updatedRequest, 'rejected', $request->input('rejection_reason'));
            }

            return redirect()->back()->with('success', 'Request rejected and full amount refunded to Player account.');
        } catch (\Exception $e) {
            return redirect()->back()->with('error', \App\Support\SafeError::message($e));
        }
    }

    /**
     * Direct Agent Balance Withdrawal Submission
     * (DISABLED per specification: Direct Withdrawal from Agent Balance is removed/disabled)
     */
    public function withdraw(Request $request)
    {
        return redirect()->back()->with('error', 'Direct Agent Balance Withdrawal has been disabled. Please contact administration for balance settlements.');
    }

    /**
     * Calculate today's commission in Bangladesh Time (Asia/Dhaka) for an agent.
     */
    private function calculateTodayCommission($user = null, $agentProfile = null, $agentModel = null): float
    {
        if (is_object($user) && (get_class($user) === 'App\Models\AgentProfile' || get_class($user) === 'App\Models\Agent')) {
            $agentModel = $agentProfile;
            $agentProfile = $user;
            $user = null;
        }

        [$bdStart, $bdEnd] = \App\Helpers\DateHelper::getBdTodayRange();

        $profileId = $agentProfile->id ?? null;
        $agentModelId = $agentModel->id ?? null;

        if (!$profileId && !$agentModelId) {
            return 0.00;
        }

        // Sum commission strictly from Player Top-Up and Player Withdraw transactions for BD today
        $txCommission = (float) AgentTransaction::where(function($q) use ($profileId, $agentModelId) {
            if ($profileId) {
                $q->orWhere('agent_id', $profileId);
            }
            if ($agentModelId) {
                $q->orWhere('agent_id', $agentModelId);
            }
        })
        ->whereIn('type', ['deposit', 'withdraw'])
        ->where('target_user_identifier', 'not like', 'Daily Commission Conversion%')
        ->where('target_user_identifier', 'not like', 'Admin Balance Adjustment%')
        ->where('target_user_identifier', 'not like', 'Agent Deposit%')
        ->whereBetween('created_at', [$bdStart, $bdEnd])
        ->sum('commission');

        return round(max(0.00, $txCommission), 2);
    }

    /**
     * Agent Balance Load History (Self deposits & Admin balance adjustments).
     * Strictly balance top-ups/credits into agent's main balance, excluding player operations and commission conversions.
     */
    public function balanceLoads(Request $request)
    {
        [$user, $agentProfile, $agentModel] = $this->resolveAgentContext();

        if (!$agentModel && !$user) {
            return redirect()->route('agent.login')->with('error', 'Please login with an Agent account.');
        }

        $agentId = $agentModel ? $agentModel->id : ($user->id ?? 0);
        $agentBalance = $agentModel ? (float) $agentModel->balance : ($user->wallet->agent_balance ?? 0.0);
        $commissionBalance = $agentModel ? (float) $agentModel->commission_balance : ($user->wallet->agent_commission_balance ?? 0.0);

        // Date range filtering
        $fromDate = $request->input('from_date');
        $toDate = $request->input('to_date');

        // 1. Query Self-Deposits (AgentDeposit)
        $depositQuery = AgentDeposit::with('paymentMethod')->where('agent_id', $agentId);
        if ($fromDate) {
            $depositQuery->where('created_at', '>=', \Carbon\Carbon::parse($fromDate, 'Asia/Dhaka')->startOfDay());
        }
        if ($toDate) {
            $depositQuery->where('created_at', '<=', \Carbon\Carbon::parse($toDate, 'Asia/Dhaka')->endOfDay());
        }
        $selfDeposits = $depositQuery->get()->map(function ($item) {
            return (object) [
                'id' => $item->id,
                'type' => 'self_deposit',
                'source' => 'Deposit Request (' . ($item->payment_method_name ?? 'Gateway') . ')',
                'reference' => $item->deposit_number ?? ('AGDEP-' . $item->id),
                'trx_id' => $item->transaction_id ?? 'N/A',
                'sender_number' => $item->sender_number ?? 'N/A',
                'amount' => (float)$item->amount,
                'status' => $item->status,
                'note' => $item->admin_note ?? 'Self-deposit via payment gateway',
                'created_at' => $item->created_at,
                'processed_at' => $item->processed_at,
            ];
        });

        // 2. Query Admin Manual Balance Adjustments (AgentTransaction)
        $adminTxQuery = AgentTransaction::where('agent_id', $agentId)
            ->where(function ($q) {
                $q->where('type', 'deposit')
                  ->orWhere('type', 'adjustment');
            })
            ->where(function ($q) {
                $q->where('target_user_identifier', 'like', 'Admin Balance Adjustment%')
                  ->orWhere('target_user_identifier', 'like', 'Admin Balance Add%')
                  ->orWhere('target_user_identifier', 'like', 'Admin Credit%');
            });

        if ($fromDate) {
            $adminTxQuery->where('created_at', '>=', \Carbon\Carbon::parse($fromDate, 'Asia/Dhaka')->startOfDay());
        }
        if ($toDate) {
            $adminTxQuery->where('created_at', '<=', \Carbon\Carbon::parse($toDate, 'Asia/Dhaka')->endOfDay());
        }

        $adminAdjustments = $adminTxQuery->get()->map(function ($item) {
            return (object) [
                'id' => $item->id,
                'type' => 'admin_adjustment',
                'source' => 'Admin Balance Credit',
                'reference' => 'ADM-ADJ-' . $item->id,
                'trx_id' => 'ADMIN-' . $item->id,
                'sender_number' => 'System/Admin',
                'amount' => (float)$item->amount,
                'status' => 'approved',
                'note' => $item->target_user_identifier,
                'created_at' => $item->created_at,
                'processed_at' => $item->created_at,
            ];
        });

        // Merge and sort chronologically descending
        $allLoads = $selfDeposits->concat($adminAdjustments)->sortByDesc('created_at')->values();

        // Summary Statistics
        $totalApprovedLoaded = (float) $allLoads->where('status', 'approved')->sum('amount');
        $totalPendingLoads = (float) $allLoads->where('status', 'pending')->sum('amount');
        $totalLoadsCount = $allLoads->count();

        // Manual Pagination
        $page = (int) $request->input('page', 1);
        $perPage = 15;
        $paginatedLoads = new \Illuminate\Pagination\LengthAwarePaginator(
            $allLoads->forPage($page, $perPage)->values(),
            $allLoads->count(),
            $perPage,
            $page,
            ['path' => $request->url(), 'query' => $request->query()]
        );

        return view('agent.balance_loads', compact(
            'user',
            'agentProfile',
            'agentModel',
            'agentBalance',
            'commissionBalance',
            'paginatedLoads',
            'totalApprovedLoaded',
            'totalPendingLoads',
            'totalLoadsCount',
            'fromDate',
            'toDate'
        ));
    }

    /**
     * Agent Commission Convert History.
     * Records of automated daily conversions from Commission Balance to Main Balance.
     */
    public function commissionHistory(Request $request)
    {
        [$user, $agentProfile, $agentModel] = $this->resolveAgentContext();

        if (!$agentModel && !$user) {
            return redirect()->route('agent.login')->with('error', 'Please login with an Agent account.');
        }

        $agentBalance = $agentModel ? (float) $agentModel->balance : ($user->wallet->agent_balance ?? 0.0);
        $commissionBalance = $agentModel ? (float) $agentModel->commission_balance : ($user->wallet->agent_commission_balance ?? 0.0);

        // Collect all potential agent identifiers across tables
        $agentIds = array_unique(array_filter([
            $agentModel ? $agentModel->id : null,
            $agentProfile ? ($agentProfile->agent_id ?? $agentProfile->id) : null,
            $agentProfile ? $agentProfile->id : null,
            $user ? $user->id : null,
        ]));

        $baseQuery = AgentTransaction::whereIn('agent_id', $agentIds)
            ->where(function ($q) {
                $q->where('target_user_identifier', 'like', 'Daily Commission Conversion%')
                  ->orWhere('target_user_identifier', 'like', '%Commission Conversion%');
            });

        // Summary metrics
        $totalConverted = (float) (clone $baseQuery)->sum('amount');

        $todayStart = \Carbon\Carbon::now('Asia/Dhaka')->startOfDay();
        $todayConverted = (float) (clone $baseQuery)->where('created_at', '>=', $todayStart)->sum('amount');

        $monthStart = \Carbon\Carbon::now('Asia/Dhaka')->startOfMonth();
        $monthConverted = (float) (clone $baseQuery)->where('created_at', '>=', $monthStart)->sum('amount');

        // Apply Date Range Filter if provided
        $fromDate = $request->input('from_date');
        $toDate = $request->input('to_date');

        $filteredQuery = clone $baseQuery;

        if ($fromDate) {
            $filteredQuery->where('created_at', '>=', \Carbon\Carbon::parse($fromDate, 'Asia/Dhaka')->startOfDay());
        }
        if ($toDate) {
            $filteredQuery->where('created_at', '<=', \Carbon\Carbon::parse($toDate, 'Asia/Dhaka')->endOfDay());
        }

        $totalFilteredConverted = (float) (clone $filteredQuery)->sum('amount');
        $totalFilteredCount = (clone $filteredQuery)->count();

        $conversions = $filteredQuery->latest('id')->paginate(15)->withQueryString();

        return view('agent.commission_history', compact(
            'user',
            'agentProfile',
            'agentModel',
            'agentBalance',
            'commissionBalance',
            'totalConverted',
            'todayConverted',
            'monthConverted',
            'totalFilteredConverted',
            'totalFilteredCount',
            'conversions',
            'fromDate',
            'toDate'
        ));
    }

    /**
     * Dedicated Agent Profile Page.
     */
    public function profile()
    {
        [$user, $agentProfile, $agentModel] = $this->resolveAgentContext();

        if (!$agentModel && !$user) {
            return redirect()->route('agent.login')->with('error', 'Please login with an Agent account.');
        }

        $agentBalance = $agentModel ? (float) $agentModel->balance : ($user->wallet->agent_balance ?? 0.0);
        $commissionBalance = $agentModel ? (float) $agentModel->commission_balance : ($user->wallet->agent_commission_balance ?? 0.0);

        return view('agent.profile', compact('user', 'agentProfile', 'agentModel', 'agentBalance', 'commissionBalance'));
    }

    /**
     * Update Agent Password / Security.
     */
    public function updatePassword(Request $request)
    {
        [$user, $agentProfile, $agentModel] = $this->resolveAgentContext();

        if (!$agentModel && !$user) {
            return redirect()->route('agent.login')->with('error', 'Please login with an Agent account.');
        }

        $request->validate([
            'current_password' => 'required|string',
            'password' => 'required|string|min:6|confirmed',
        ]);

        $account = $agentModel ?? $user;
        if (!\Illuminate\Support\Facades\Hash::check($request->current_password, $account->password)) {
            return redirect()->back()->with('error', 'বর্তমান পাসওয়ার্ড সঠিক নয় (Incorrect current password)।');
        }

        $account->password = \Illuminate\Support\Facades\Hash::make($request->password);
        $account->save();

        if ($agentModel && $user && $user->id !== $agentModel->id) {
            $user->password = $account->password;
            $user->save();
        }

        return redirect()->back()->with('success', 'পাসওয়ার্ড সফলভাবে পরিবর্তন করা হয়েছে।');
    }

    /**
     * Register / Update Agent Device FCM Token
     */
    public function saveAgentPushToken(Request $request)
    {
        $agent = \Illuminate\Support\Facades\Auth::guard('agent')->user();
        $realAgentId = null;
        if ($agent && isset($agent->id)) {
            $realAgentId = $agent->id;
        } else {
            [$user, $agentProfile] = $this->resolveAgentContext();
            if ($agentProfile && !empty($agentProfile->agent_id)) {
                $realAgentId = $agentProfile->agent_id;
            } elseif ($agentProfile) {
                $realAgentId = $agentProfile->id;
            } elseif ($user) {
                $profile = \App\Models\AgentProfile::where('user_id', $user->id)->first();
                $realAgentId = $profile ? ($profile->agent_id ?? $profile->id) : $user->id;
            }
        }

        if (!$realAgentId) {
            return response()->json(['success' => false, 'message' => 'Unauthorized agent access'], 401);
        }

        $token = $request->input('fcm_token') ?? $request->input('token');
        if (!$token || str_starts_with((string)$token, 'http')) {
            return response()->json(['success' => false, 'message' => 'Valid FCM Token is required'], 422);
        }

        $sub = \App\Services\FirebaseService::registerDeviceToken(
            $token,
            'agent',
            $realAgentId,
            $request->userAgent(),
            $request->input('device_uuid')
        );

        return response()->json([
            'success' => true,
            'message' => 'এজেন্ট ডিভাইস সফলভাবে পুশ নোটিফিকেশনে নিবন্ধিত হয়েছে।',
            'subscription_id' => $sub->id,
        ]);
    }
}
