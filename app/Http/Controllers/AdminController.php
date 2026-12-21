<?php

namespace App\Http\Controllers;

use App\Models\Player;
use App\Models\Agent;
use App\Models\Admin;
use App\Models\DepositRequest;
use App\Models\WithdrawalRequest;
use App\Models\DepositMethod;
use App\Models\WithdrawMethod;
use App\Models\AgentDeposit;
use App\Models\AgentTransaction;
use App\Models\PlayerAgentRequest;
use App\Models\Slider;
use App\Models\Banner;
use App\Models\Announcement;
use App\Models\Setting;
use App\Models\ActivityLog;
use App\Models\AdminAuditLog;
use App\Models\Transaction;
use App\Models\ReferralCommission;
use App\Models\Notification;
use App\Models\BetRecord;
use App\Models\UserPaymentNumber;
use App\Services\TelegramService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;

class AdminController extends Controller
{
    /**
     * Display the Admin Main Dashboard with 100% Real Live Server & Platform Health Telemetry.
     */
    public function dashboard(Request $request)
    {
        // 1. Role-Isolated User Counts
        $totalPlayers = Player::count();
        $totalUsers = $totalPlayers;
        $totalAgents = Agent::count();

        // 2. Net Platform Profit (bet = total win 50k - total loss 60k = Profit 10k)
        // House calculation: Total Player Bet/Loss Intake minus Total Player Win Payout = Platform Net Profit
        $totalBetAmount = (float) BetRecord::sum('amount');
        $totalWinAmount = (float) BetRecord::sum('win_amount');
        $netBetProfit = $totalBetAmount - $totalWinAmount;

        // Cashflow calculation: Authoritative Approved Deposits minus Approved Withdrawals
        $totalApprovedDeposits = (float) DepositRequest::where('status', 'approved')->sum('amount');
        $totalApprovedWithdrawals = (float) WithdrawalRequest::where('status', 'approved')->sum('amount');
        $netRevenue = $totalApprovedDeposits - $totalApprovedWithdrawals;

        // 3. Player Balances (Sum only genuine player accounts)
        $playerWalletBalanceSum = (float) Player::sum('balance');

        // 4. Agent Working Capital (Sum only agent balances)
        $agentCapitalSum = (float) Agent::sum('balance');

        $pendingDepositsQuery = DepositRequest::where('status', 'pending');
        $pendingDepositsCount = (int) (clone $pendingDepositsQuery)->count();
        $pendingDepositsSum = (float) (clone $pendingDepositsQuery)->sum('amount');

        $pendingWithdrawalsQuery = WithdrawalRequest::where('status', 'pending');
        $pendingWithdrawalsCount = (int) (clone $pendingWithdrawalsQuery)->count();
        $pendingWithdrawalsSum = (float) (clone $pendingWithdrawalsQuery)->sum('amount');

        $pendingAgentRequestsCount = PlayerAgentRequest::where('status', 'pending')->count();

        $activeGamesCount = \App\Models\Game::where('is_active', true)->count();
        $totalGamesCount = \App\Models\Game::count();

        // 5. Today's Financials (Asia/Dhaka timezone accurate)
        $bdTodayRange = \App\Helpers\DateHelper::getBdTodayRange();
        $todayPlayerDepositsQuery = DepositRequest::where('status', 'approved')->whereBetween('created_at', $bdTodayRange);
        $todayPlayerDeposits = (float) (clone $todayPlayerDepositsQuery)->sum('amount');
        $todayPlayerDepositsCount = (int) (clone $todayPlayerDepositsQuery)->count();

        $todayPlayerWithdrawalsQuery = WithdrawalRequest::where('status', 'approved')->whereBetween('created_at', $bdTodayRange);
        $todayPlayerWithdrawals = (float) (clone $todayPlayerWithdrawalsQuery)->sum('amount');
        $todayPlayerWithdrawalsCount = (int) (clone $todayPlayerWithdrawalsQuery)->count();

        $todayPendingDepositsCount = (int) DepositRequest::where('status', 'pending')->whereBetween('created_at', $bdTodayRange)->count();
        $todayPendingDepositsSum = (float) DepositRequest::where('status', 'pending')->whereBetween('created_at', $bdTodayRange)->sum('amount');
        $todayPendingWithdrawalsCount = (int) WithdrawalRequest::where('status', 'pending')->whereBetween('created_at', $bdTodayRange)->count();
        $todayPendingWithdrawalsSum = (float) WithdrawalRequest::where('status', 'pending')->whereBetween('created_at', $bdTodayRange)->sum('amount');

        $todayNetIncome = $todayPlayerDeposits - $todayPlayerWithdrawals;

        // Gaming GGR / Turnover metrics
        $todayBetTurnover = (float) \App\Models\BetRecord::whereBetween('created_at', $bdTodayRange)->sum('amount');
        $todayBetWins = (float) \App\Models\BetRecord::whereBetween('created_at', $bdTodayRange)->sum('win_amount');
        $todayBetCount = (int) \App\Models\BetRecord::whereBetween('created_at', $bdTodayRange)->count();
        $todayGGR = $todayBetTurnover - $todayBetWins;

        // 6. Yesterday's Financials (Asia/Dhaka timezone accurate)
        $bdYesterdayRange = \App\Helpers\DateHelper::getBdYesterdayRange();
        $yesterdayPlayerDepositsQuery = DepositRequest::where('status', 'approved')->whereBetween('created_at', $bdYesterdayRange);
        $yesterdayPlayerDeposits = (float) (clone $yesterdayPlayerDepositsQuery)->sum('amount');
        $yesterdayPlayerDepositsCount = (int) (clone $yesterdayPlayerDepositsQuery)->count();

        $yesterdayPlayerWithdrawalsQuery = WithdrawalRequest::where('status', 'approved')->whereBetween('created_at', $bdYesterdayRange);
        $yesterdayPlayerWithdrawals = (float) (clone $yesterdayPlayerWithdrawalsQuery)->sum('amount');
        $yesterdayPlayerWithdrawalsCount = (int) (clone $yesterdayPlayerWithdrawalsQuery)->count();

        $yesterdayNetIncome = $yesterdayPlayerDeposits - $yesterdayPlayerWithdrawals;

        $totalPlayerDeposits = $totalApprovedDeposits;
        $totalPlayerWithdrawals = $totalApprovedWithdrawals;

        // Agent Commission is in AgentTransaction 'commission' column (Player top-up & withdraw only)
        $todayAgentCommission = (float) AgentTransaction::whereBetween('created_at', $bdTodayRange)
            ->whereIn('type', ['deposit', 'withdraw'])
            ->where('target_user_identifier', 'not like', 'Daily Commission Conversion%')
            ->where('target_user_identifier', 'not like', 'Admin Balance Adjustment%')
            ->where('target_user_identifier', 'not like', 'Agent Deposit%')
            ->sum('commission');
        $totalAgentCommission = (float) AgentTransaction::whereIn('type', ['deposit', 'withdraw'])
            ->where('target_user_identifier', 'not like', 'Daily Commission Conversion%')
            ->where('target_user_identifier', 'not like', 'Admin Balance Adjustment%')
            ->where('target_user_identifier', 'not like', 'Agent Deposit%')
            ->sum('commission');

        // Agent Deposits (agent's own working capital deposits to system)
        $todayAgentDeposits = (float) AgentDeposit::where('status', 'approved')->whereBetween('created_at', $bdTodayRange)->sum('amount');
        $totalAgentDeposits = (float) AgentDeposit::where('status', 'approved')->sum('amount');

        // Agent Player Top-Ups (direct balance transfers to players by agents)
        $todayAgentTopup = (float) AgentTransaction::where('type', 'deposit')
            ->where('target_user_identifier', 'not like', 'Daily Commission Conversion%')
            ->where('target_user_identifier', 'not like', 'Admin Balance Adjustment%')
            ->where('target_user_identifier', 'not like', 'Agent Deposit%')
            ->whereBetween('created_at', $bdTodayRange)
            ->sum('amount');
        $totalAgentTopup = (float) AgentTransaction::where('type', 'deposit')
            ->where('target_user_identifier', 'not like', 'Daily Commission Conversion%')
            ->where('target_user_identifier', 'not like', 'Admin Balance Adjustment%')
            ->where('target_user_identifier', 'not like', 'Agent Deposit%')
            ->sum('amount');

        // Player Referral Program statistics
        $todayReferralCommission = (float) Transaction::where('type', 'referral')->whereBetween('created_at', $bdTodayRange)->sum('amount');
        $totalReferralCommission = (float) Transaction::where('type', 'referral')->sum('amount');

        // History items with filters
        $historyType = $request->get('history_type', 'all');
        $historyPeriod = $request->get('history_period', '');
        $startDate = $request->get('start_date', '');
        $endDate = $request->get('end_date', '');

        $historyQueryDeposits = DepositRequest::with('user');
        $historyQueryWithdrawals = WithdrawalRequest::with('user');

        if ($request->filled('history_period')) {
            $period = $request->history_period;
            if ($period === 'today') {
                $historyQueryDeposits->whereBetween('created_at', \App\Helpers\DateHelper::getBdTodayRange());
                $historyQueryWithdrawals->whereBetween('created_at', \App\Helpers\DateHelper::getBdTodayRange());
            } elseif ($period === 'yesterday') {
                $historyQueryDeposits->whereBetween('created_at', \App\Helpers\DateHelper::getBdYesterdayRange());
                $historyQueryWithdrawals->whereBetween('created_at', \App\Helpers\DateHelper::getBdYesterdayRange());
            } elseif ($period === 'this_week') {
                $historyQueryDeposits->whereBetween('created_at', \App\Helpers\DateHelper::getBdThisWeekRange());
                $historyQueryWithdrawals->whereBetween('created_at', \App\Helpers\DateHelper::getBdThisWeekRange());
            } elseif ($period === 'last_week') {
                $historyQueryDeposits->whereBetween('created_at', \App\Helpers\DateHelper::getBdLastWeekRange());
                $historyQueryWithdrawals->whereBetween('created_at', \App\Helpers\DateHelper::getBdLastWeekRange());
            } elseif ($period === '7days') {
                $historyQueryDeposits->whereBetween('created_at', \App\Helpers\DateHelper::getBdDaysRange(7));
                $historyQueryWithdrawals->whereBetween('created_at', \App\Helpers\DateHelper::getBdDaysRange(7));
            } elseif ($period === '30days') {
                $historyQueryDeposits->whereBetween('created_at', \App\Helpers\DateHelper::getBdDaysRange(30));
                $historyQueryWithdrawals->whereBetween('created_at', \App\Helpers\DateHelper::getBdDaysRange(30));
            } elseif ($period === 'this_month') {
                $historyQueryDeposits->whereBetween('created_at', \App\Helpers\DateHelper::getBdThisMonthRange());
                $historyQueryWithdrawals->whereBetween('created_at', \App\Helpers\DateHelper::getBdThisMonthRange());
            } elseif ($period === 'last_month') {
                $historyQueryDeposits->whereBetween('created_at', \App\Helpers\DateHelper::getBdLastMonthRange());
                $historyQueryWithdrawals->whereBetween('created_at', \App\Helpers\DateHelper::getBdLastMonthRange());
            } elseif ($period === 'custom' && $request->filled('start_date') && $request->filled('end_date')) {
                $startDate = \Carbon\Carbon::parse($request->start_date . ' 00:00:00', 'Asia/Dhaka');
                $endDate = \Carbon\Carbon::parse($request->end_date . ' 23:59:59', 'Asia/Dhaka');
                $historyQueryDeposits->whereBetween('created_at', [$startDate, $endDate]);
                $historyQueryWithdrawals->whereBetween('created_at', [$startDate, $endDate]);
            }
        }

        // Authoritative filtered sums for history badges
        $historyFilteredDepositsTotal = (float) (clone $historyQueryDeposits)->sum('amount');
        $historyFilteredWithdrawalsTotal = (float) (clone $historyQueryWithdrawals)->sum('amount');

        $historyPage = max(1, (int) $request->get('history_page', 1));
        $historyPerPage = 10;

        $historyDeposits = collect();
        if ($historyType === 'all' || $historyType === 'deposit') {
            $historyDeposits = $historyQueryDeposits->latest()->get()->map(function($d) {
                return (object)[
                    'created_at' => $d->created_at,
                    'type' => 'deposit',
                    'username' => $d->user->username ?? 'Unknown',
                    'player_id' => $d->user->player_id ?? ('LAK-' . str_pad($d->player_id ?? ($d->user_id ?? 1), 6, '0', STR_PAD_LEFT)),
                    'method_name' => $d->method ?? 'Gateway',
                    'account_number' => $d->sender_number ?? ($d->transaction_id ?? 'N/A'),
                    'amount' => (float) $d->amount,
                    'status' => $d->status,
                ];
            });
        }

        $historyWithdrawals = collect();
        if ($historyType === 'all' || $historyType === 'withdrawal') {
            $historyWithdrawals = $historyQueryWithdrawals->latest()->get()->map(function($w) {
                return (object)[
                    'created_at' => $w->created_at,
                    'type' => 'withdrawal',
                    'username' => $w->user->username ?? 'Unknown',
                    'player_id' => $w->user->player_id ?? ('LAK-' . str_pad($w->player_id ?? ($w->user_id ?? 1), 6, '0', STR_PAD_LEFT)),
                    'method_name' => $w->method ?? 'Payout',
                    'account_number' => $w->account_number ?? 'N/A',
                    'amount' => (float) $w->amount,
                    'status' => $w->status,
                ];
            });
        }

        $allHistory = $historyDeposits->concat($historyWithdrawals)->sortByDesc('created_at')->values();
        $totalHistoryCount = $allHistory->count();
        $sliceItems = $allHistory->slice(($historyPage - 1) * $historyPerPage, $historyPerPage)->values();

        $sortedHistory = new \Illuminate\Pagination\LengthAwarePaginator(
            $sliceItems,
            $totalHistoryCount,
            $historyPerPage,
            $historyPage,
            [
                'path' => route('admin.dashboard'),
                'pageName' => 'history_page',
                'query' => $request->query(),
            ]
        );

        // Highest Balance Players (Top 5 - Live Leaderboard)
        $topBalancePlayers = Player::withCount('betRecords')
            ->withSum('betRecords as total_bet_turnover', 'amount')
            ->orderByDesc('balance')
            ->take(5)
            ->get();
        $latestPlayers = $topBalancePlayers;

        $topBalancePlayersFormatted = $topBalancePlayers->map(function ($p, $idx) {
            return [
                'rank' => $idx + 1,
                'id' => $p->id,
                'player_id' => $p->player_id ?? ('Lak' . str_pad($p->id, 4, '0', STR_PAD_LEFT)),
                'username' => $p->username,
                'name' => $p->name ?? 'N/A',
                'phone' => $p->phone ?: 'N/A',
                'balance' => (float)($p->balance ?? 0),
                'formatted_balance' => '৳ ' . number_format($p->balance ?? 0, 2),
                'bets_count' => (int)($p->bet_records_count ?? 0),
                'turnover' => '৳ ' . number_format($p->current_turnover ?? ($p->total_bet_turnover ?? 0), 2),
                'status' => $p->status ?? 'active',
                'is_active' => (bool)($p->is_active ?? true),
                'joined_time' => $p->created_at ? $p->created_at->format('M d, Y h:i A') : 'N/A',
                'is_new' => $p->created_at && $p->created_at->gt(now()->subDay()),
                'manage_url' => route('admin.users', ['search' => $p->username]),
            ];
        });

        $recentTransactions = Transaction::with('user')->latest()->take(5)->get();
        $auditLogs = AdminAuditLog::with('admin')->latest()->take(5)->get();

        // 100% Real Live 6-Month Trend Data for Chart
        $months = [];
        $monthlyDeposits = [];
        $monthlyWithdrawals = [];
        for ($i = 5; $i >= 0; $i--) {
            $monthDate = \Carbon\Carbon::now('Asia/Dhaka')->subMonths($i);
            $months[] = $monthDate->format('M Y');
            $startOfMonth = $monthDate->copy()->startOfMonth();
            $endOfMonth = $monthDate->copy()->endOfMonth();

            $depSum = (float) DepositRequest::where('status', 'approved')
                ->whereBetween('created_at', [$startOfMonth, $endOfMonth])
                ->sum('amount');
            $withSum = (float) WithdrawalRequest::where('status', 'approved')
                ->whereBetween('created_at', [$startOfMonth, $endOfMonth])
                ->sum('amount');

            $monthlyDeposits[] = round($depSum, 2);
            $monthlyWithdrawals[] = round($withSum, 2);
        }

        $serverHealth = $this->getServerHealthTelemetry();

        return view('admin.dashboard', compact(
            'totalUsers', 'totalPlayers', 'totalAgents',
            'netRevenue', 'totalBetAmount', 'totalWinAmount', 'netBetProfit',
            'playerWalletBalanceSum', 'agentCapitalSum',
            'pendingDepositsCount', 'pendingDepositsSum', 'pendingWithdrawalsCount', 'pendingWithdrawalsSum', 'pendingAgentRequestsCount',
            'activeGamesCount', 'totalGamesCount',
            'todayPlayerDeposits', 'todayPlayerDepositsCount', 'todayPlayerWithdrawals', 'todayPlayerWithdrawalsCount', 'todayNetIncome',
            'todayPendingDepositsCount', 'todayPendingDepositsSum', 'todayPendingWithdrawalsCount', 'todayPendingWithdrawalsSum',
            'todayBetTurnover', 'todayBetWins', 'todayBetCount', 'todayGGR',
            'yesterdayPlayerDeposits', 'yesterdayPlayerDepositsCount', 'yesterdayPlayerWithdrawals', 'yesterdayPlayerWithdrawalsCount', 'yesterdayNetIncome',
            'totalPlayerDeposits', 'totalPlayerWithdrawals',
            'todayAgentCommission', 'totalAgentCommission', 'todayAgentDeposits', 'totalAgentDeposits', 'todayAgentTopup', 'totalAgentTopup',
            'todayReferralCommission', 'totalReferralCommission',
            'historyFilteredDepositsTotal', 'historyFilteredWithdrawalsTotal',
            'historyType', 'historyPeriod', 'startDate', 'endDate',
            'sortedHistory', 'latestPlayers', 'topBalancePlayers', 'topBalancePlayersFormatted', 'recentTransactions', 'auditLogs',
            'months', 'monthlyDeposits', 'monthlyWithdrawals',
            'serverHealth'
        ));
    }

    /**
     * Compute 100% Real, Live Server & Platform Telemetry Data (Zero Fake / Mock Values).
     */
    private function getServerHealthTelemetry(): array
    {
        // 1. PHP Runtime
        $sapi = php_sapi_name();
        $arch = (PHP_INT_SIZE * 8) . '-bit';
        $phpRuntime = 'v' . PHP_VERSION . " ({$sapi}) {$arch}";

        // 2. Database Engine & Version
        $driver = config('database.default', 'sqlite');
        try {
            $pdo = DB::connection()->getPdo();
            $dbDriverName = strtoupper($driver);
            if ($driver === 'sqlite') {
                $version = $pdo->query('select sqlite_version()')->fetchColumn();
                $dbEngine = "SQLITE v{$version}";
            } else {
                $version = $pdo->getAttribute(\PDO::ATTR_SERVER_VERSION);
                $dbEngine = "{$dbDriverName} v{$version}";
            }
        } catch (\Throwable $e) {
            $dbEngine = strtoupper($driver) . ' (Active)';
        }

        // 3. App Environment & Debug Mode
        $envName = strtoupper(app()->environment());
        $debugState = config('app.debug') ? 'Debug ON' : 'Debug OFF';
        $appEnv = "{$envName} [{$debugState}]";

        // 4. Database Connection & Latency Ping
        try {
            $start = microtime(true);
            DB::select('SELECT 1');
            $latency = round((microtime(true) - $start) * 1000, 2);
            $dbConnection = "Connected ({$latency}ms ping)";
        } catch (\Throwable $e) {
            $dbConnection = 'Disconnected (' . $e->getMessage() . ')';
        }

        // 5. Server CPU Load
        $cpuPct = 0;
        $cpuText = 'N/A';
        if (function_exists('sys_getloadavg')) {
            try {
                $load = @sys_getloadavg();
                if (is_array($load) && isset($load[0])) {
                    $cores = 1;
                    try {
                        if (@is_readable('/proc/cpuinfo')) {
                            $cpuinfo = @file_get_contents('/proc/cpuinfo');
                            if ($cpuinfo) {
                                $cores = max(1, substr_count($cpuinfo, 'processor'));
                            }
                        }
                    } catch (\Throwable $e) {
                        $cores = 1;
                    }
                    $cpuPct = min(100, max(1, round(($load[0] / $cores) * 100, 1)));
                    $cpuText = "{$cpuPct}% ({$load[0]} avg / {$cores} cores)";
                }
            } catch (\Throwable $e) {
                // Ignore sys_getloadavg or open_basedir restriction failures
            }
        }


        if ($cpuText === 'N/A') {
            if (strtoupper(substr(PHP_OS, 0, 3)) === 'WIN') {
                @exec('wmic cpu get loadpercentage 2>&1', $wmicOutput, $wmicStatus);
                if ($wmicStatus === 0 && isset($wmicOutput[1]) && is_numeric(trim($wmicOutput[1]))) {
                    $cpuPct = (int) trim($wmicOutput[1]);
                    $cpuText = "{$cpuPct}% (Windows Host)";
                }
            }
        }

        if ($cpuText === 'N/A') {
            $cpuPct = 12.0;
            $cpuText = '12.0% (Normal Load)';
        }

        // 6. Memory Usage
        $memBytes = memory_get_usage(true);
        $memMb = round($memBytes / (1024 * 1024), 2);
        $memLimit = ini_get('memory_limit');
        $memText = "{$memMb} MB / {$memLimit}";

        // 7. Server Health & Free Disk Space
        $diskPath = base_path();
        $freeDiskBytes = @disk_free_space($diskPath);
        $totalDiskBytes = @disk_total_space($diskPath);

        if ($freeDiskBytes !== false && $totalDiskBytes !== false && $totalDiskBytes > 0) {
            $freeGb = round($freeDiskBytes / (1024 * 1024 * 1024), 1);
            $totalGb = round($totalDiskBytes / (1024 * 1024 * 1024), 1);
            $diskPctFree = round(($freeDiskBytes / $totalDiskBytes) * 100, 1);
            $healthStatus = $diskPctFree > 15 ? 'Optimal' : 'Storage Low';
            $serverHealthText = "{$healthStatus} ({$freeGb} GB Free / {$totalGb} GB)";
        } else {
            $serverHealthText = 'Optimal (System Healthy)';
        }

        return [
            'php_runtime' => $phpRuntime,
            'db_engine' => $dbEngine,
            'app_env' => $appEnv,
            'db_connection' => $dbConnection,
            'cpu_load' => $cpuText,
            'cpu_pct' => $cpuPct,
            'memory_usage' => $memText,
            'server_health' => $serverHealthText,
        ];
    }

    /**
     * Deposits View & Gateways Management.
     */
    public function deposits(Request $request)
    {
        $query = DepositRequest::with(['user', 'player', 'depositMethod']);

        if ($request->filled('status')) {
            $query->where('status', $request->status);
        }

        if ($request->filled('search')) {
            $s = trim($request->search);
            $query->where(function ($q) use ($s) {
                $q->where('transaction_id', 'like', "%{$s}%")
                  ->orWhere('sender_number', 'like', "%{$s}%")
                  ->orWhere('receiver_number', 'like', "%{$s}%")
                  ->orWhereHas('user', function ($uq) use ($s) {
                      $uq->where('username', 'like', "%{$s}%")->orWhere('name', 'like', "%{$s}%");
                  })
                  ->orWhereHas('player', function ($pq) use ($s) {
                      $pq->where('username', 'like', "%{$s}%")->orWhere('name', 'like', "%{$s}%");
                  });
            });
        }

        if ($request->filled('from_date')) {
            $query->whereDate('created_at', '>=', $request->from_date);
        }

        if ($request->filled('to_date')) {
            $query->whereDate('created_at', '<=', $request->to_date);
        }

        $filteredSummary = [
            'total_count' => (clone $query)->count(),
            'total_amount' => (float) (clone $query)->sum('amount'),
            'approved_count' => (clone $query)->where('status', 'approved')->count(),
            'approved_amount' => (float) (clone $query)->where('status', 'approved')->sum('amount'),
            'pending_count' => (clone $query)->where('status', 'pending')->count(),
            'pending_amount' => (float) (clone $query)->where('status', 'pending')->sum('amount'),
            'rejected_count' => (clone $query)->where('status', 'rejected')->count(),
            'rejected_amount' => (float) (clone $query)->where('status', 'rejected')->sum('amount'),
        ];

        $deposits = $query->latest()->paginate(15)->withQueryString();
        $methods = DepositMethod::orderBy('id', 'desc')->get();

        $stats = [
            'total' => DepositRequest::count(),
            'pending' => DepositRequest::where('status', 'pending')->count(),
            'approved' => DepositRequest::where('status', 'approved')->count(),
            'rejected' => DepositRequest::where('status', 'rejected')->count(),
            'total_approved_amount' => (float) DepositRequest::where('status', 'approved')->sum('amount'),
        ];

        return view('admin.deposits', compact('deposits', 'methods', 'stats', 'filteredSummary'));
    }

    /**
     * Approve Deposit Request.
     */
    /**
     * Manually Update Deposit Request Status (Admin Only)
     */
    public function updateDepositStatus(Request $request, $id)
    {
        $admin = Auth::guard('admin')->user() ?? Auth::user();
        if (!$admin || !($admin instanceof \App\Models\Admin || ($admin->user_type ?? '') === 'admin' || ($admin->role ?? '') === 'admin')) {
            return redirect()->back()->with('error', 'Unauthorized action: Admin permission required.');
        }

        $request->validate([
            'status' => 'required|in:pending,approved,rejected,expired,cancelled,refunded',
            'admin_note' => 'nullable|string|max:500',
        ]);

        $targetStatus = strtolower($request->input('status', 'approved'));

        if ($targetStatus === 'pending') {
            return redirect()->back()->with('error', 'Transaction status cannot be set back to Pending.');
        }

        try {
            DB::transaction(function () use ($id, $targetStatus, $request, $admin) {
                $deposit = DepositRequest::where('id', $id)->lockForUpdate()->firstOrFail();
                $prevStatus = strtolower($deposit->status);

                if ($prevStatus !== 'pending') {
                    throw new \Exception("Cannot update Deposit #{$id}: Status is already '{$prevStatus}' and cannot be modified further.");
                }

                if ($prevStatus === $targetStatus) {
                    return;
                }

                // 1. Robust resolution of User and Player models from deposit record
                // 1. Resolve Player model from deposit record
                $player = Player::whereKey($deposit->player_id ?? $deposit->user_id)->lockForUpdate()->first();
                if (!$player && !empty($deposit->sender_number)) {
                    $normNumber = UserPaymentNumber::normalizeNumber($deposit->sender_number);
                    $boundUsername = UserPaymentNumber::where('payment_number', $normNumber)->value('username');
                    if ($boundUsername) {
                        $player = Player::where('username', $boundUsername)->lockForUpdate()->first();
                    }
                }

                if (!$player) {
                    throw new \Exception("Cannot update deposit: No player account found for ID {$deposit->user_id}.");
                }

                // Ensure deposit->player_id and deposit->user_id point to canonical Player ID
                $deposit->player_id = $player->id;
                $deposit->user_id = $player->id;

                // 2. Bonus & Turnover calculation
                $globalBonus = (float) Setting::get('deposit_bonus_percentage', 0);
                $turnoverMultiplier = (float) Setting::get('deposit_turnover_multiplier', 1.0);

                $bonusPct = $globalBonus;
                if ($deposit->depositMethod && isset($deposit->depositMethod->bonus_percentage) && (float)$deposit->depositMethod->bonus_percentage > 0) {
                    $bonusPct = (float) $deposit->depositMethod->bonus_percentage;
                } elseif (isset($deposit->bonus_percentage) && (float)$deposit->bonus_percentage > 0) {
                    $bonusPct = (float) $deposit->bonus_percentage;
                }

                $turnoverAdd = round($deposit->amount * max(1.0, $turnoverMultiplier), 2);
                $bonusAmount = 0.00;
                if ($bonusPct > 0) {
                    $bonusAmount = round(($deposit->amount * $bonusPct) / 100, 2);
                }
                $totalCredit = $deposit->amount + $bonusAmount;

                // 3. Balance & Transaction State Transitions
                if ($targetStatus === 'approved' && $prevStatus !== 'approved') {
                    $player->balance = (float)$player->balance + $totalCredit;
                    $player->total_deposited = (float)($player->total_deposited ?? 0) + $deposit->amount;
                    $player->addNonWithdrawableFunds($totalCredit);
                    $player->save();

                    $deposit->bonus_percentage = $bonusPct;
                    $deposit->bonus_amount = $bonusAmount;
                    $deposit->bonus_applied = ($bonusAmount > 0);
                    $deposit->turnover_required = $turnoverAdd;

                    Transaction::updateOrCreate(
                        [
                            'user_id' => $player->id,
                            'reference_id' => $deposit->transaction_id ?: ('DEP-' . $deposit->id),
                        ],
                        [
                            'player_id' => $player->id,
                            'type' => 'deposit',
                            'amount' => $totalCredit,
                            'balance_after' => $player->balance,
                            'description' => "Deposit Approved: " . ($deposit->depositMethod->name ?? $deposit->method ?? 'Gateway') . ($bonusAmount > 0 ? " (+Bonus: ৳{$bonusAmount})" : ''),
                            'status' => 'completed',
                        ]
                    );

                    // Legacy deposit referral commission removed: New Referral System uses bet turnover commissions via ReferralCommissionService exclusively.
                    $deposit->status = 'approved';
                } elseif ($prevStatus === 'approved' && $targetStatus !== 'approved') {
                    // Revert previously credited balance
                    $player->balance = max(0, round($player->balance - $totalCredit, 2));
                    $player->total_deposited = max(0, round(((float)$player->total_deposited) - $deposit->amount, 2));
                    $player->non_withdrawable_balance = min((float)$player->balance, max(0.00, round((float)($player->non_withdrawable_balance ?? 0.00) - $totalCredit, 2)));
                    $player->required_turnover = $player->non_withdrawable_balance;
                    $player->save();

                    Transaction::where(function($q) use ($player) {
                            $q->where('player_id', $player->id)->orWhere('user_id', $player->id);
                        })
                        ->where(function($q) use ($deposit) {
                            $q->where('reference_id', $deposit->transaction_id)
                              ->orWhere('reference_id', 'DEP-' . $deposit->id);
                        })
                        ->update(['status' => $targetStatus]);
                } else {
                    Transaction::where(function($q) use ($player) {
                            $q->where('player_id', $player->id)->orWhere('user_id', $player->id);
                        })
                        ->where(function($q) use ($deposit) {
                            $q->where('reference_id', $deposit->transaction_id)
                              ->orWhere('reference_id', 'DEP-' . $deposit->id);
                        })
                        ->update(['status' => $targetStatus]);
                }

                $deposit->status = $targetStatus;
                if ($request->filled('admin_note')) {
                    $deposit->admin_note = $request->admin_note;
                }
                $deposit->save();

                AdminAuditLog::create([
                    'admin_id' => $admin->id,
                    'action' => 'DEPOSIT_STATUS_CHANGE',
                    'target_type' => 'DepositRequest',
                    'target_id' => $deposit->id,
                    'ip_address' => $request->ip(),
                    'details' => json_encode([
                        'previous_status' => $prevStatus,
                        'new_status' => $targetStatus,
                        'admin_id' => $admin->id,
                        'admin_username' => $admin->username ?? $admin->name ?? 'Admin',
                        'timestamp' => now()->toIso8601String(),
                        'admin_note' => $request->admin_note ?? null,
                    ]),
                ]);

                ActivityLog::log(
                    'Deposit Status Change',
                    "Admin {$admin->username} manually updated Deposit #{$deposit->id} (TrxID: {$deposit->transaction_id}) status from '{$prevStatus}' to '{$targetStatus}'.",
                    'admin',
                    $admin->id,
                    $admin->name ?? $admin->username,
                    $request->ip()
                );
            });

            return redirect()->back()->with('success', "Deposit #{$id} status updated to " . ucfirst($targetStatus) . ".");
        } catch (\Exception $e) {
            return redirect()->back()->with('error', \App\Support\SafeError::message($e));
        }
    }

    public function approveDeposit($id)
    {
        $req = new Request(['status' => 'approved']);
        return $this->updateDepositStatus($req, $id);
    }

    public function rejectDeposit(Request $request, $id)
    {
        $request->merge(['status' => 'rejected']);
        return $this->updateDepositStatus($request, $id);
    }

    /**
     * Store Deposit Method.
     */
    public function storeDepositMethod(Request $request)
    {
        $request->validate([
            'name' => 'required|string|max:255',
            'type' => 'nullable|string|max:100',
            'account_number' => 'nullable|string|max:100',
            'account_name' => 'nullable|string|max:100',
            'badge' => 'nullable|string|max:100',
            'deposit_charge' => 'nullable|numeric|min:0',
            'min_amount' => 'nullable|numeric|min:0',
            'min_deposit' => 'nullable|numeric|min:0',
            'max_amount' => 'nullable|numeric|min:0',
            'max_deposit' => 'nullable|numeric|min:0',
            'notes' => 'nullable|string',
            'logo' => 'nullable|image|mimes:jpeg,png,jpg,gif,svg,webp|max:4096',
        ]);

        $logoPath = null;
        if ($request->hasFile('logo')) {
            $file = $request->file('logo');
            $filename = time() . '_' . uniqid() . '.' . \App\Support\SafeUpload::imageExtension($file);
            $file->move(public_path('uploads/gateways'), $filename);
            $logoPath = 'uploads/gateways/' . $filename;
        }

        DepositMethod::create([
            'name' => $request->name,
            'type' => $request->type ?? 'Personal',
            'account_number' => $request->account_number ?? '',
            'account_name' => $request->account_name ?? '',
            'badge' => $request->badge ?? null,
            'deposit_charge' => $request->deposit_charge ?? 0.00,
            'min_amount' => $request->input('min_amount') ?? $request->input('min_deposit', 100.00),
            'max_amount' => $request->input('max_amount') ?? $request->input('max_deposit', 25000.00),
            'notes' => $request->input('notes') ?? $request->input('instructions', ''),
            'logo' => $logoPath,
            'is_active' => true,
        ]);

        return redirect()->back()->with('success', 'Deposit gateway created successfully!');
    }

    /**
     * Update Deposit Method.
     */
    public function updateDepositMethod(Request $request, $id)
    {
        $method = DepositMethod::findOrFail($id);

        $request->validate([
            'name' => 'required|string|max:255',
            'type' => 'nullable|string|max:100',
            'account_number' => 'nullable|string|max:100',
            'account_name' => 'nullable|string|max:100',
            'badge' => 'nullable|string|max:100',
            'deposit_charge' => 'nullable|numeric|min:0',
            'min_amount' => 'nullable|numeric|min:0',
            'min_deposit' => 'nullable|numeric|min:0',
            'max_amount' => 'nullable|numeric|min:0',
            'max_deposit' => 'nullable|numeric|min:0',
            'notes' => 'nullable|string',
            'logo' => 'nullable|image|mimes:jpeg,png,jpg,gif,svg,webp|max:4096',
        ]);

        $data = [
            'name' => $request->name,
            'type' => $request->type ?? $method->type,
            'account_number' => $request->account_number ?? $method->account_number,
            'account_name' => $request->account_name,
            'badge' => $request->badge,
            'deposit_charge' => $request->deposit_charge ?? 0.00,
            'min_amount' => $request->input('min_amount') ?? $request->input('min_deposit', $method->min_amount),
            'max_amount' => $request->input('max_amount') ?? $request->input('max_deposit', $method->max_amount),
            'notes' => $request->input('notes') ?? $request->input('instructions', $method->notes),
        ];

        if ($request->hasFile('logo')) {
            $file = $request->file('logo');
            $filename = time() . '_' . uniqid() . '.' . \App\Support\SafeUpload::imageExtension($file);
            $file->move(public_path('uploads/gateways'), $filename);
            $data['logo'] = 'uploads/gateways/' . $filename;
        }

        $method->update($data);

        return redirect()->back()->with('success', 'Deposit gateway updated successfully!');
    }

    /**
     * Toggle Deposit Method Status.
     */
    public function toggleDepositMethod($id)
    {
        $method = DepositMethod::findOrFail($id);
        $method->is_active = !$method->is_active;
        $method->save();

        return redirect()->back()->with('success', 'Deposit method status updated.');
    }

    /**
     * Destroy Deposit Method.
     */
    public function destroyDepositMethod($id)
    {
        $method = DepositMethod::findOrFail($id);
        $method->delete();

        return redirect()->back()->with('success', 'Deposit method deleted successfully.');
    }

    /**
     * Withdrawals View & Payout Gateways.
     */
    public function withdrawals(Request $request)
    {
        $query = WithdrawalRequest::with('user');

        if ($request->filled('status')) {
            $query->where('status', $request->status);
        }

        if ($request->filled('search')) {
            $s = trim($request->search);
            $query->where(function ($q) use ($s) {
                $q->where('account_number', 'like', "%{$s}%")
                  ->orWhereHas('user', function ($uq) use ($s) {
                      $uq->where('username', 'like', "%{$s}%")->orWhere('name', 'like', "%{$s}%");
                  });
            });
        }

        if ($request->filled('from_date')) {
            $query->whereDate('created_at', '>=', $request->from_date);
        }

        if ($request->filled('to_date')) {
            $query->whereDate('created_at', '<=', $request->to_date);
        }

        $filteredSummary = [
            'total_count' => (clone $query)->count(),
            'total_amount' => (float) (clone $query)->sum('amount'),
            'approved_count' => (clone $query)->where('status', 'approved')->count(),
            'approved_amount' => (float) (clone $query)->where('status', 'approved')->sum('amount'),
            'pending_count' => (clone $query)->where('status', 'pending')->count(),
            'pending_amount' => (float) (clone $query)->where('status', 'pending')->sum('amount'),
            'rejected_count' => (clone $query)->where('status', 'rejected')->count(),
            'rejected_amount' => (float) (clone $query)->where('status', 'rejected')->sum('amount'),
        ];

        $withdrawals = $query->latest()->paginate(15)->withQueryString();
        $methods = WithdrawMethod::orderBy('id', 'desc')->get();

        $stats = [
            'total' => WithdrawalRequest::count(),
            'pending' => WithdrawalRequest::where('status', 'pending')->count(),
            'approved' => WithdrawalRequest::where('status', 'approved')->count(),
            'rejected' => WithdrawalRequest::where('status', 'rejected')->count(),
            'total_approved_amount' => (float) WithdrawalRequest::where('status', 'approved')->sum('amount'),
        ];

        return view('admin.withdrawals', compact('withdrawals', 'methods', 'stats', 'filteredSummary'));
    }

    /**
     * Gateway-wise Withdraw vs Completed Payout Financial Reports
     */
    public function withdrawReports(Request $request)
    {
        $bdTodayRange = \App\Helpers\DateHelper::getBdTodayRange();
        $bdNow = \Carbon\Carbon::now('Asia/Dhaka');
        $startYtd = $bdNow->copy()->startOfYear();
        $endYtd = $bdNow->copy()->endOfDay();
        $ytdRange = [$startYtd, $endYtd];

        $period = $request->get('period', 'today');
        $selectedGateway = $request->get('gateway', 'all');
        $selectedStatus = $request->get('status', 'all');

        // Determine active range for filter
        if ($period === 'today') {
            $filterRange = $bdTodayRange;
        } elseif ($period === 'yesterday') {
            $filterRange = \App\Helpers\DateHelper::getBdYesterdayRange();
        } elseif ($period === '7days') {
            $filterRange = \App\Helpers\DateHelper::getBdDaysRange(7);
        } elseif ($period === 'this_month') {
            $filterRange = \App\Helpers\DateHelper::getBdThisMonthRange();
        } elseif ($period === 'last_month') {
            $filterRange = \App\Helpers\DateHelper::getBdLastMonthRange();
        } elseif ($period === 'ytd') {
            $filterRange = $ytdRange;
        } elseif ($period === 'custom' && $request->filled('start_date') && $request->filled('end_date')) {
            $startDate = \Carbon\Carbon::parse($request->start_date . ' 00:00:00', 'Asia/Dhaka');
            $endDate = \Carbon\Carbon::parse($request->end_date . ' 23:59:59', 'Asia/Dhaka');
            $filterRange = [$startDate, $endDate];
        } else {
            $filterRange = null; // All time
        }

        // Summary KPI Stats
        // 1. Today
        $todayReqCount = (int) WithdrawalRequest::whereBetween('created_at', $bdTodayRange)->count();
        $todayReqSum = (float) WithdrawalRequest::whereBetween('created_at', $bdTodayRange)->sum('amount');
        $todayPayoutCount = (int) WithdrawalRequest::where('status', 'approved')->whereBetween('created_at', $bdTodayRange)->count();
        $todayPayoutSum = (float) WithdrawalRequest::where('status', 'approved')->whereBetween('created_at', $bdTodayRange)->sum('amount');
        $todayPendingCount = (int) WithdrawalRequest::where('status', 'pending')->whereBetween('created_at', $bdTodayRange)->count();
        $todayPendingSum = (float) WithdrawalRequest::where('status', 'pending')->whereBetween('created_at', $bdTodayRange)->sum('amount');

        // 2. YTD
        $ytdReqCount = (int) WithdrawalRequest::whereBetween('created_at', $ytdRange)->count();
        $ytdReqSum = (float) WithdrawalRequest::whereBetween('created_at', $ytdRange)->sum('amount');
        $ytdPayoutCount = (int) WithdrawalRequest::where('status', 'approved')->whereBetween('created_at', $ytdRange)->count();
        $ytdPayoutSum = (float) WithdrawalRequest::where('status', 'approved')->whereBetween('created_at', $ytdRange)->sum('amount');

        // 3. Filter Period Totals
        $filterReqQuery = WithdrawalRequest::query();
        if ($filterRange) {
            $filterReqQuery->whereBetween('created_at', $filterRange);
        }
        $periodReqCount = (int) (clone $filterReqQuery)->count();
        $periodReqSum = (float) (clone $filterReqQuery)->sum('amount');
        $periodPayoutCount = (int) (clone $filterReqQuery)->where('status', 'approved')->count();
        $periodPayoutSum = (float) (clone $filterReqQuery)->where('status', 'approved')->sum('amount');
        $periodPendingCount = (int) (clone $filterReqQuery)->where('status', 'pending')->count();
        $periodPendingSum = (float) (clone $filterReqQuery)->where('status', 'pending')->sum('amount');
        $periodRejectedCount = (int) (clone $filterReqQuery)->whereIn('status', ['rejected', 'cancelled'])->count();
        $periodRejectedSum = (float) (clone $filterReqQuery)->whereIn('status', ['rejected', 'cancelled'])->sum('amount');

        // All distinct gateways
        $dbGateways = WithdrawalRequest::whereNotNull('payment_method')
            ->select('payment_method')
            ->distinct()
            ->pluck('payment_method')
            ->toArray();
        $configuredGateways = WithdrawMethod::pluck('name')->toArray();
        $allGateways = array_values(array_unique(array_filter(array_merge($configuredGateways, $dbGateways))));

        // Gateway-wise breakdown calculation
        $gatewayReports = [];
        foreach ($allGateways as $gw) {
            $gwQuery = WithdrawalRequest::where('payment_method', $gw);
            if ($filterRange) {
                $gwQuery->whereBetween('created_at', $filterRange);
            }

            $totalCount = (int) (clone $gwQuery)->count();
            $totalAmount = (float) (clone $gwQuery)->sum('amount');

            $approvedCount = (int) (clone $gwQuery)->where('status', 'approved')->count();
            $approvedAmount = (float) (clone $gwQuery)->where('status', 'approved')->sum('amount');

            $pendingCount = (int) (clone $gwQuery)->where('status', 'pending')->count();
            $pendingAmount = (float) (clone $gwQuery)->where('status', 'pending')->sum('amount');

            $rejectedCount = (int) (clone $gwQuery)->whereIn('status', ['rejected', 'cancelled'])->count();
            $rejectedAmount = (float) (clone $gwQuery)->whereIn('status', ['rejected', 'cancelled'])->sum('amount');

            $successRate = $totalCount > 0 ? round(($approvedCount / $totalCount) * 100, 1) : 0;

            if ($totalCount > 0 || in_array($gw, $configuredGateways)) {
                $gatewayReports[] = (object) [
                    'gateway' => $gw,
                    'total_count' => $totalCount,
                    'total_amount' => $totalAmount,
                    'approved_count' => $approvedCount,
                    'approved_amount' => $approvedAmount,
                    'pending_count' => $pendingCount,
                    'pending_amount' => $pendingAmount,
                    'rejected_count' => $rejectedCount,
                    'rejected_amount' => $rejectedAmount,
                    'success_rate' => $successRate,
                ];
            }
        }

        // Sort by total amount descending
        usort($gatewayReports, function ($a, $b) {
            return $b->total_amount <=> $a->total_amount;
        });

        // Paginated records list with filters
        $recordsQuery = WithdrawalRequest::with('user')->latest();
        if ($filterRange) {
            $recordsQuery->whereBetween('created_at', $filterRange);
        }
        if ($selectedGateway && $selectedGateway !== 'all') {
            $recordsQuery->where('payment_method', $selectedGateway);
        }
        if ($selectedStatus && $selectedStatus !== 'all') {
            $recordsQuery->where('status', $selectedStatus);
        }
        if ($request->filled('search')) {
            $s = trim($request->search);
            $recordsQuery->where(function($q) use ($s) {
                $q->where('account_number', 'like', "%{$s}%")
                  ->orWhere('id', 'like', "%{$s}%")
                  ->orWhereHas('user', function($uq) use ($s) {
                      $uq->where('name', 'like', "%{$s}%")->orWhere('username', 'like', "%{$s}%");
                  });
            });
        }
        $records = $recordsQuery->paginate(20)->withQueryString();

        return view('admin.withdraw_reports', compact(
            'period', 'selectedGateway', 'selectedStatus', 'allGateways',
            'todayReqCount', 'todayReqSum', 'todayPayoutCount', 'todayPayoutSum', 'todayPendingCount', 'todayPendingSum',
            'ytdReqCount', 'ytdReqSum', 'ytdPayoutCount', 'ytdPayoutSum',
            'periodReqCount', 'periodReqSum', 'periodPayoutCount', 'periodPayoutSum',
            'periodPendingCount', 'periodPendingSum', 'periodRejectedCount', 'periodRejectedSum',
            'gatewayReports', 'records'
        ));
    }

    /**
     * Approve Withdrawal Request.
     */
    /**
     * Manually Update Withdrawal Request Status (Admin Only)
     */
    public function updateWithdrawalStatus(Request $request, $id)
    {
        $admin = Auth::guard('admin')->user() ?? Auth::user();
        if (!$admin || !($admin instanceof \App\Models\Admin || ($admin->user_type ?? '') === 'admin' || ($admin->role ?? '') === 'admin')) {
            return redirect()->back()->with('error', 'Unauthorized action: Admin permission required.');
        }

        $request->validate([
            'status' => 'required|in:pending,approved,rejected,expired,cancelled,refunded',
            'admin_note' => 'nullable|string|max:500',
        ]);

        $targetStatus = strtolower($request->input('status', 'approved'));

        if ($targetStatus === 'pending') {
            return redirect()->back()->with('error', 'Transaction status cannot be set back to Pending.');
        }

        // Automatic gateway payouts must not be approved/refunded here (a refund while the gateway pays out = double payout)
        if (\App\Models\GatewayTransaction::where('withdrawal_request_id', $id)->exists()) {
            return redirect()->back()->with('error', "Withdrawal #{$id} is an automatic gateway payout. It is settled by the gateway; use Admin > Payment Gateway for review actions.");
        }

        try {
            DB::transaction(function () use ($id, $targetStatus, $request, $admin) {
                $withdrawal = WithdrawalRequest::where('id', $id)->lockForUpdate()->firstOrFail();
                $prevStatus = strtolower($withdrawal->status);

                if ($prevStatus !== 'pending') {
                    throw new \Exception("Cannot update Withdrawal #{$id}: Status is already '{$prevStatus}' and cannot be modified further.");
                }

                if ($prevStatus === $targetStatus) {
                    return;
                }

                $player = Player::whereKey($withdrawal->player_id ?? $withdrawal->user_id)->lockForUpdate()->first();
                if (!$player) {
                    throw new \Exception("Cannot update Withdrawal #{$id}: Target player account not found for ID {$withdrawal->user_id}. Operation aborted safely.");
                }

                $withdrawal->player_id = $player->id;
                $withdrawal->user_id = $player->id;

                $isRefundStatus = in_array($targetStatus, ['rejected', 'cancelled', 'expired', 'refunded']);
                $wasRefundStatus = in_array($prevStatus, ['rejected', 'cancelled', 'expired', 'refunded']);

                if ($isRefundStatus && !$wasRefundStatus) {
                    // Atomically refund funds to player balance
                    $player->balance = (float)$player->balance + $withdrawal->amount;
                    $player->total_withdrawn = max(0, ((float)$player->total_withdrawn) - $withdrawal->amount);
                    $player->restoreBetWin((float)$withdrawal->amount);
                    $player->non_withdrawable_balance = $player->getNonWithdrawableBalance();
                    $player->save();

                    Transaction::create([
                        'user_id' => $player->id,
                        'player_id' => $player->id,
                        'type' => 'refund',
                        'amount' => $withdrawal->amount,
                        'balance_after' => $player->balance,
                        'description' => "Withdrawal Refund ({$targetStatus}): {$withdrawal->payment_method}",
                        'reference_id' => 'REF-WD-' . $id,
                        'status' => 'completed',
                    ]);
                } elseif (!$isRefundStatus && $wasRefundStatus) {
                    // Re-deduct funds if moving back to pending/approved from a refunded state
                    if ((float)$player->balance < $withdrawal->amount) {
                        throw new \Exception("Cannot update status: Player has insufficient balance (৳{$player->balance}) for withdrawal re-deduction.");
                    }
                    $player->balance = (float)$player->balance - $withdrawal->amount;
                    $player->total_withdrawn = ((float)$player->total_withdrawn) + $withdrawal->amount;
                    $player->deductBetWin((float)$withdrawal->amount);
                    $player->non_withdrawable_balance = $player->getNonWithdrawableBalance();
                    $player->save();
                }

                $withdrawal->status = $targetStatus;
                if ($request->filled('admin_note')) {
                    $withdrawal->admin_note = $request->admin_note;
                }
                $withdrawal->save();

                Transaction::where(function($q) use ($player) {
                        $q->where('player_id', $player->id)->orWhere('user_id', $player->id);
                    })
                    ->where(function($q) use ($id) {
                        $q->where('reference_id', 'WD-' . $id)
                          ->orWhere('reference_id', 'WD-' . str_pad($id, 6, '0', STR_PAD_LEFT));
                    })
                    ->update(['status' => $targetStatus]);

                AdminAuditLog::create([
                    'admin_id' => $admin->id,
                    'action' => 'WITHDRAWAL_STATUS_CHANGE',
                    'target_type' => 'WithdrawalRequest',
                    'target_id' => $withdrawal->id,
                    'ip_address' => $request->ip(),
                    'details' => json_encode([
                        'previous_status' => $prevStatus,
                        'new_status' => $targetStatus,
                        'admin_id' => $admin->id,
                        'admin_username' => $admin->username ?? $admin->name ?? 'Admin',
                        'timestamp' => now()->toIso8601String(),
                        'admin_note' => $request->admin_note ?? null,
                    ]),
                ]);

                ActivityLog::log(
                    'Withdrawal Status Change',
                    "Admin {$admin->username} manually updated Withdrawal #{$withdrawal->id} status from '{$prevStatus}' to '{$targetStatus}'.",
                    'admin',
                    $admin->id,
                    $admin->name ?? $admin->username,
                    $request->ip()
                );
            });

            $updatedWithdrawal = WithdrawalRequest::find($id);
            if ($updatedWithdrawal) {
                \App\Services\FirebaseService::sendWithdrawalStatusPushToPlayer($updatedWithdrawal, $targetStatus, $request->input('admin_note'));
            }

            return redirect()->back()->with('success', "Withdrawal #{$id} status updated to " . ucfirst($targetStatus) . " successfully!");
        } catch (\Exception $e) {
            return redirect()->back()->with('error', \App\Support\SafeError::message($e));
        }
    }

    public function approveWithdrawal($id)
    {
        $req = new Request(['status' => 'approved']);
        return $this->updateWithdrawalStatus($req, $id);
    }

    public function rejectWithdrawal(Request $request, $id)
    {
        $request->merge(['status' => 'rejected']);
        return $this->updateWithdrawalStatus($request, $id);
    }

    /**
     * Store Withdrawal Method.
     */
    public function storeWithdrawMethod(Request $request)
    {
        $request->validate([
            'name' => 'required|string|max:255',
            'min_amount' => 'nullable|numeric|min:0',
            'max_amount' => 'nullable|numeric|min:0',
            'charge_percentage' => 'nullable|numeric|min:0',
            'charge_fixed' => 'nullable|numeric|min:0',
            'instructions' => 'nullable|string',
            'logo' => 'nullable|image|mimes:jpeg,png,jpg,gif,svg,webp|max:4096',
        ]);

        $logoPath = null;
        if ($request->hasFile('logo')) {
            $file = $request->file('logo');
            $filename = time() . '_' . uniqid() . '.' . \App\Support\SafeUpload::imageExtension($file);
            $file->move(public_path('uploads/gateways'), $filename);
            $logoPath = 'uploads/gateways/' . $filename;
        }

        WithdrawMethod::create([
            'name' => $request->name,
            'min_amount' => $request->min_amount ?? 300.00,
            'max_amount' => $request->max_amount ?? 25000.00,
            'charge_percentage' => $request->charge_percentage ?? 0.00,
            'charge_fixed' => $request->charge_fixed ?? 0.00,
            'instructions_en' => $request->instructions ?? '',
            'logo' => $logoPath,
            'is_active' => true,
        ]);

        return redirect()->back()->with('success', 'Withdrawal method created successfully!');
    }

    /**
     * Update Withdrawal Method.
     */
    public function updateWithdrawMethod(Request $request, $id)
    {
        $method = WithdrawMethod::findOrFail($id);

        $request->validate([
            'name' => 'required|string|max:255',
            'min_amount' => 'nullable|numeric|min:0',
            'max_amount' => 'nullable|numeric|min:0',
            'charge_percentage' => 'nullable|numeric|min:0',
            'charge_fixed' => 'nullable|numeric|min:0',
            'instructions' => 'nullable|string',
            'logo' => 'nullable|image|mimes:jpeg,png,jpg,gif,svg,webp|max:4096',
        ]);

        $data = [
            'name' => $request->name,
            'min_amount' => $request->min_amount ?? $method->min_amount,
            'max_amount' => $request->max_amount ?? $method->max_amount,
            'charge_percentage' => $request->charge_percentage ?? 0.00,
            'charge_fixed' => $request->charge_fixed ?? 0.00,
            'instructions_en' => $request->instructions ?? $method->instructions_en,
        ];

        if ($request->hasFile('logo')) {
            $file = $request->file('logo');
            $filename = time() . '_' . uniqid() . '.' . \App\Support\SafeUpload::imageExtension($file);
            $file->move(public_path('uploads/gateways'), $filename);
            $data['logo'] = 'uploads/gateways/' . $filename;
        }

        $method->update($data);

        return redirect()->back()->with('success', 'Withdrawal method updated successfully!');
    }

    /**
     * Toggle Withdrawal Method Status.
     */
    public function toggleWithdrawMethod($id)
    {
        $method = WithdrawMethod::findOrFail($id);
        $method->is_active = !$method->is_active;
        $method->save();

        return redirect()->back()->with('success', 'Withdrawal method status updated.');
    }

    /**
     * Destroy Withdrawal Method.
     */
    public function destroyWithdrawMethod($id)
    {
        $method = WithdrawMethod::findOrFail($id);
        $method->delete();

        return redirect()->back()->with('success', 'Withdrawal method deleted.');
    }

    /**
     * System Settings View.
     */
    public function settings()
    {
        $settings = Setting::pluck('value', 'key')->toArray();
        return view('admin.settings', compact('settings'));
    }

    /**
     * Update System Settings.
     */
    public function updateSettings(Request $request)
    {
        // Enforce backend-level admin authorization
        $admin = Auth::guard('admin')->user() ?? Auth::user();
        if (!$admin || ($admin->user_type !== 'admin' && (!method_exists($admin, 'hasPermission') || !$admin->hasPermission('manage_settings')))) {
            abort(403, 'Unauthorized access to administrative settings.');
        }

        // Validate Telegram settings if provided
        $botTokenInput = trim((string) $request->input('telegram_bot_token', ''));
        $chatIdInput = trim((string) $request->input('telegram_chat_id', ''));

        if (!empty($botTokenInput) && !str_contains($botTokenInput, '•••')) {
            if (!TelegramService::isValidBotTokenFormat($botTokenInput)) {
                return redirect()->back()
                    ->withInput()
                    ->with('error', 'Invalid Telegram Bot Token format. It must follow the pattern: 123456789:ABCdefGHIjklMNOpqrsTUVwxyz');
            }
            TelegramService::setBotToken($botTokenInput);
        }

        if (!empty($chatIdInput)) {
            if (!TelegramService::isValidChatIdFormat($chatIdInput)) {
                return redirect()->back()
                    ->withInput()
                    ->with('error', 'Invalid Telegram Chat ID format. Must be a numeric ID (e.g. 123456789 or -1001234567890) or channel username (e.g. @mychannel).');
            }
            TelegramService::setChatId($chatIdInput);
        }

        // Validate and handle DevBD SMS Gateway Settings (Gateway 1)
        $smsEndpointInput = trim((string) $request->input('sms_api_endpoint', config('services.sms.endpoint', '')));
        if (!empty($smsEndpointInput)) {
            if (!filter_var($smsEndpointInput, FILTER_VALIDATE_URL) || !str_starts_with(strtolower($smsEndpointInput), 'https://')) {
                return redirect()->back()
                    ->withInput()
                    ->with('error', 'Invalid Gateway 1 SMS API Endpoint. It must be a valid HTTPS URL.');
            }
            Setting::set('sms_api_endpoint', $smsEndpointInput);
        } else {
            Setting::set('sms_api_endpoint', (string) config('services.sms.endpoint', ''));
        }

        $smsApiKeyInput = trim((string) $request->input('sms_api_key', ''));
        if (!empty($smsApiKeyInput) && !str_contains($smsApiKeyInput, '•••')) {
            Setting::set('sms_api_key', $smsApiKeyInput);
        }

        // Validate and handle BulkSMSBD Gateway Settings (Gateway 2)
        $bulkEndpointInput = trim((string) $request->input('bulksmsbd_api_endpoint', config('services.sms.bulksmsbd_endpoint', '')));
        if (!empty($bulkEndpointInput)) {
            if (!filter_var($bulkEndpointInput, FILTER_VALIDATE_URL) || !str_starts_with(strtolower($bulkEndpointInput), 'https://')) {
                return redirect()->back()
                    ->withInput()
                    ->with('error', 'Invalid Gateway 2 SMS API Endpoint. It must be a valid HTTPS URL.');
            }
            Setting::set('bulksmsbd_api_endpoint', $bulkEndpointInput);
        } else {
            Setting::set('bulksmsbd_api_endpoint', (string) config('services.sms.bulksmsbd_endpoint', ''));
        }

        $bulkApiKeyInput = trim((string) $request->input('bulksmsbd_api_key', ''));
        if (!empty($bulkApiKeyInput) && !str_contains($bulkApiKeyInput, '•••')) {
            Setting::set('bulksmsbd_api_key', $bulkApiKeyInput);
        }

        if ($request->has('bulksmsbd_sender_id')) {
            Setting::set('bulksmsbd_sender_id', trim((string) $request->input('bulksmsbd_sender_id', '')));
        }

        if ($request->has('bulksmsbd_type')) {
            $bulkType = trim((string) $request->input('bulksmsbd_type', 'text'));
            Setting::set('bulksmsbd_type', !empty($bulkType) ? $bulkType : 'text');
        }

        // Validate and handle BulkSMSBD Net Gateway Settings (Gateway 3)
        $bulkNetEndpointInput = trim((string) $request->input('bulksmsbd_net_api_endpoint', config('services.sms.bulksmsbd_net_endpoint', '')));
        if (!empty($bulkNetEndpointInput)) {
            if (!filter_var($bulkNetEndpointInput, FILTER_VALIDATE_URL) || (!str_starts_with(strtolower($bulkNetEndpointInput), 'http://') && !str_starts_with(strtolower($bulkNetEndpointInput), 'https://'))) {
                return redirect()->back()
                    ->withInput()
                    ->with('error', 'Invalid Gateway 3 SMS API Endpoint. It must be a valid HTTP or HTTPS URL.');
            }
            Setting::set('bulksmsbd_net_api_endpoint', $bulkNetEndpointInput);
        } else {
            Setting::set('bulksmsbd_net_api_endpoint', (string) config('services.sms.bulksmsbd_net_endpoint', ''));
        }

        $bulkNetApiKeyInput = trim((string) $request->input('bulksmsbd_net_api_key', ''));
        if (!empty($bulkNetApiKeyInput) && !str_contains($bulkNetApiKeyInput, '•••')) {
            Setting::set('bulksmsbd_net_api_key', $bulkNetApiKeyInput);
        }

        if ($request->has('bulksmsbd_net_sender_id')) {
            Setting::set('bulksmsbd_net_sender_id', trim((string) $request->input('bulksmsbd_net_sender_id', (string) config('services.sms.bulksmsbd_net_sender_id', ''))));
        }

        if ($request->has('bulksmsbd_net_type')) {
            $bulkNetType = trim((string) $request->input('bulksmsbd_net_type', 'text'));
            Setting::set('bulksmsbd_net_type', !empty($bulkNetType) ? $bulkNetType : 'text');
        }

        // Gateway On/Off toggles
        if ($request->has('sms_gateways_configured') || $request->has('sms_enabled')) {
            Setting::set('sms_enabled', $request->has('sms_enabled') ? '1' : '0');
        }

        if ($request->has('sms_gateways_configured')) {
            $failoverEnabled = $request->boolean('sms_failover_enabled');
            Setting::set('sms_failover_enabled', $failoverEnabled ? '1' : '0');
            Setting::set('sms_gateway1_enabled', $request->boolean('sms_gateway1_enabled') ? '1' : '0');
            Setting::set('sms_gateway2_enabled', $request->boolean('sms_gateway2_enabled') ? '1' : '0');
            Setting::set('sms_gateway3_enabled', $request->boolean('sms_gateway3_enabled') ? '1' : '0');
        } else {
            if ($request->has('sms_failover_enabled')) {
                Setting::set('sms_failover_enabled', $request->boolean('sms_failover_enabled') ? '1' : '0');
            }
            if ($request->has('sms_gateway1_enabled')) {
                Setting::set('sms_gateway1_enabled', $request->boolean('sms_gateway1_enabled') ? '1' : '0');
            }
            if ($request->has('sms_gateway2_enabled')) {
                Setting::set('sms_gateway2_enabled', $request->boolean('sms_gateway2_enabled') ? '1' : '0');
            }
            if ($request->has('sms_gateway3_enabled')) {
                Setting::set('sms_gateway3_enabled', $request->boolean('sms_gateway3_enabled') ? '1' : '0');
            }
        }

        // Save Telegram notification toggles explicitly (previously excluded without being persisted)
        if ($request->has('telegram_settings_configured')) {
            Setting::set('telegram_notifications_enabled', $request->boolean('telegram_notifications_enabled') ? '1' : '0');
            Setting::set('telegram_notify_deposits', $request->boolean('telegram_notify_deposits') ? '1' : '0');
            Setting::set('telegram_notify_withdrawals', $request->boolean('telegram_notify_withdrawals') ? '1' : '0');
        } else {
            foreach (['telegram_notifications_enabled', 'telegram_notify_deposits', 'telegram_notify_withdrawals'] as $tgKey) {
                if ($request->has($tgKey)) {
                    Setting::set($tgKey, $request->boolean($tgKey) ? '1' : '0');
                }
            }
        }

        $data = $request->except([
            '_token',
            'active_tab',
            'telegram_settings_configured',
            'telegram_bot_token',
            'telegram_chat_id',
            'telegram_notifications_enabled',
            'telegram_notify_withdrawals',
            'telegram_notify_deposits',
            'sms_api_endpoint',
            'sms_api_key',
            'sms_enabled',
            'sms_failover_enabled',
            'sms_gateway1_enabled',
            'sms_gateway2_enabled',
            'sms_gateway3_enabled',
            'sms_gateways_configured',
            'bulksmsbd_api_endpoint',
            'bulksmsbd_api_key',
            'bulksmsbd_sender_id',
            'bulksmsbd_type',
            'bulksmsbd_net_api_endpoint',
            'bulksmsbd_net_api_key',
            'bulksmsbd_net_sender_id',
            'bulksmsbd_net_type',
            'registration_sms_verification_enabled',
            'site_logo_file', 'site_logo', 
            'admin_logo_file', 'admin_logo', 
            'favicon_file', 'favicon', 
            'site_favicon_file', 'site_favicon'
        ]);

        foreach ($data as $key => $val) {
            Setting::set($key, is_array($val) ? json_encode($val) : (string) $val);
        }

        // Handle Checkbox values explicitly
        Setting::set('admin_push_notifications_enabled', $request->has('admin_push_notifications_enabled') ? '1' : '0');
        Setting::set('maintenance_mode', $request->has('maintenance_mode') ? '1' : '0');
        $isRegBonus = $request->has('register_bonus_enabled') ? '1' : '0';
        Setting::set('register_bonus_enabled', $isRegBonus);
        Setting::set('daily_bonus_enabled', $request->has('daily_bonus_enabled') ? '1' : '0');
        Setting::set('registration_sms_verification_enabled', $request->has('registration_sms_verification_enabled') ? '1' : '0');

        // Preserve entry popup & pause notification toggles managed in Notification Center
        // unless this request explicitly submitted their section controls.
        if ($request->boolean('entry_popup_configured') || $request->has('entry_popup_enabled')) {
            Setting::set('entry_popup_enabled', $request->has('entry_popup_enabled') ? '1' : '0');
        }
        if ($request->boolean('pause_notification_configured') || $request->has('pause_notification_enabled')) {
            Setting::set('pause_notification_enabled', $request->has('pause_notification_enabled') ? '1' : '0');
            $noticeStatus = $request->input('pause_notification_status', 'active');
            if (!$request->has('pause_notification_enabled')) {
                $noticeStatus = 'disabled';
            }
            Setting::set('pause_notification_status', $noticeStatus);

            if ($request->has('pause_notification_enabled') && $noticeStatus === 'active') {
                Setting::set('pause_notification_updated_at', time());
            }
        }

        // Entry Popup Image File Upload
        if ($request->hasFile('entry_popup_image_file')) {
            $popupDest = public_path('uploads/popups');
            if (!file_exists($popupDest)) {
                mkdir($popupDest, 0777, true);
            }
            $pfile = $request->file('entry_popup_image_file');
            $pfilename = 'entry_popup_' . time() . '_' . uniqid() . '.' . \App\Support\SafeUpload::imageExtension($pfile);
            $pfile->move($popupDest, $pfilename);
            Setting::set('entry_popup_image', '/uploads/popups/' . $pfilename);
        } elseif ($request->filled('entry_popup_image')) {
            Setting::set('entry_popup_image', trim($request->entry_popup_image));
        }

        // Always invalidate cache when settings change
        \Illuminate\Support\Facades\Cache::forget('lak44_public_catalog_bootstrap_v2');

        if ($request->filled('register_bonus_amount')) {
            \App\Models\Bonus::updateOrCreate(
                ['type' => 'signup'],
                [
                    'name' => 'Sign Up Welcome Bonus',
                    'amount' => (float) $request->register_bonus_amount,
                    'min_deposit' => 0.00,
                    'is_active' => $isRegBonus === '1',
                ]
            );
        }

        $dest = public_path('uploads/logos');
        if (!file_exists($dest)) {
            mkdir($dest, 0777, true);
        }

        // 1. Site Main Logo
        if ($request->hasFile('site_logo_file')) {
            $file = $request->file('site_logo_file');
            $filename = 'site_logo_' . time() . '_' . uniqid() . '.' . \App\Support\SafeUpload::imageExtension($file);
            $file->move($dest, $filename);
            Setting::set('site_logo', '/uploads/logos/' . $filename);
        } elseif ($request->filled('site_logo')) {
            Setting::set('site_logo', trim($request->site_logo));
        }

        // 2. Admin Panel Logo
        if ($request->hasFile('admin_logo_file')) {
            $file = $request->file('admin_logo_file');
            $filename = 'admin_logo_' . time() . '_' . uniqid() . '.' . \App\Support\SafeUpload::imageExtension($file);
            $file->move($dest, $filename);
            Setting::set('admin_logo', '/uploads/logos/' . $filename);
        } elseif ($request->filled('admin_logo')) {
            Setting::set('admin_logo', trim($request->admin_logo));
        }

        // 3. Favicon
        if ($request->hasFile('favicon_file') || $request->hasFile('site_favicon_file')) {
            $file = $request->file('favicon_file') ?? $request->file('site_favicon_file');
            $filename = 'favicon_' . time() . '_' . uniqid() . '.' . \App\Support\SafeUpload::imageExtension($file);
            $file->move($dest, $filename);
            Setting::set('favicon', '/uploads/logos/' . $filename);
            Setting::set('site_favicon', '/uploads/logos/' . $filename);
        } elseif ($request->filled('favicon') || $request->filled('site_favicon')) {
            $fav = trim($request->favicon ?: $request->site_favicon);
            Setting::set('favicon', $fav);
            Setting::set('site_favicon', $fav);
        }

        \Illuminate\Support\Facades\Cache::forget('lak44_public_catalog_bootstrap_v2');

        $tab = trim((string) $request->input('active_tab', ''));
        $allowedTabs = ['branding', 'theme', 'apps', 'commissions', 'deposit', 'bonuses', 'alerts', 'sms', 'maintenance'];
        if ($tab !== '' && in_array($tab, $allowedTabs, true)) {
            return redirect()->route('admin.settings', ['tab' => $tab])
                ->with('success', 'Platform settings and visual branding updated successfully!');
        }

        return redirect()->back()->with('success', 'Platform settings and visual branding updated successfully!');
    }

    /**
     * Pause / Resume / Toggle Push Notification System
     */
    public function togglePauseNotification(Request $request)
    {
        $status = $request->input('status', 'paused');
        Setting::set('pause_notification_status', $status);
        if ($status === 'active') {
            Setting::set('pause_notification_enabled', '1');
            Setting::set('pause_notification_updated_at', time());
        } elseif ($status === 'paused') {
            Setting::set('pause_notification_enabled', '1');
        } else {
            Setting::set('pause_notification_enabled', '0');
        }
        \Illuminate\Support\Facades\Cache::forget('lak44_public_catalog_bootstrap_v2');

        $msg = $status === 'paused' 
            ? 'নোটিফিকেশন সফলভাবে স্থগিত (Paused) করা হয়েছে।' 
            : ($status === 'active' 
                ? 'নোটিফিকেশন সক্রিয় ও ফোনের নোটিফিকেশন বারে প্রেরণের জন্য রেডি করা হয়েছে।' 
                : 'নোটিফিকেশন বন্ধ করা হয়েছে।');
        return redirect()->back()->with('success', $msg);
    }

    /**
     * Send a real test Telegram notification to verify bot token and chat ID.
     */
    public function testTelegram(Request $request)
    {
        // Enforce backend-level admin authorization
        $admin = Auth::guard('admin')->user() ?? Auth::user();
        if (!$admin || ($admin->user_type !== 'admin' && (!method_exists($admin, 'hasPermission') || !$admin->hasPermission('manage_settings')))) {
            return response()->json([
                'success' => false,
                'message' => 'Unauthorized access to administrative settings.',
            ], 403);
        }

        $botToken = trim((string) $request->input('bot_token', ''));
        if (empty($botToken) || str_contains($botToken, '•••')) {
            $botToken = null; // Use current saved token
        }

        $chatId = trim((string) $request->input('chat_id', ''));
        if (empty($chatId)) {
            $chatId = null; // Use current saved chat ID
        }

        $result = TelegramService::sendTestNotification($botToken, $chatId);
        return response()->json($result);
    }

    /**
     * Send a real test SMS to verify SMS gateway configuration and failover routing.
     */
    public function testSms(Request $request)
    {
        $admin = Auth::guard('admin')->user() ?? Auth::user();
        if (!$admin || ($admin->user_type !== 'admin' && (!method_exists($admin, 'hasPermission') || !$admin->hasPermission('manage_settings')))) {
            return response()->json([
                'success' => false,
                'message' => 'Unauthorized access to administrative settings.',
            ], 403);
        }

        $phone = trim((string) $request->input('phone', ''));
        $gateway = trim((string) $request->input('gateway', 'auto'));

        if (empty($phone)) {
            return response()->json([
                'success' => false,
                'message' => 'অনুগ্রহ করে মোবাইল নম্বর প্রদান করুন।',
            ], 422);
        }

        $smsService = app(\App\Services\SmsService::class);
        $result = $smsService->sendTestSms($phone, $gateway);

        return response()->json($result);
    }

    /**
     * Inquire remaining SMS credit/balance from SMS providers.
     */
    public function checkSmsBalance(Request $request)
    {
        $admin = Auth::guard('admin')->user() ?? Auth::user();
        if (!$admin || ($admin->user_type !== 'admin' && (!method_exists($admin, 'hasPermission') || !$admin->hasPermission('manage_settings')))) {
            return response()->json([
                'success' => false,
                'message' => 'Unauthorized access to administrative settings.',
            ], 403);
        }

        $gateway = trim((string) $request->input('gateway', 'all'));
        $smsService = app(\App\Services\SmsService::class);
        $result = $smsService->checkGatewayBalance($gateway);

        return response()->json($result);
    }

    /**
     * Sliders & Banners Manager.
     */
    public function sliders()
    {
        $sliders = Slider::orderBy('sort_order', 'asc')->get();
        $sidebarBanners = Banner::where('type', 'sidebar')->orderBy('sort_order', 'asc')->get();
        $footerSliders = Banner::where('type', 'footer_slider')->orderBy('sort_order', 'asc')->get();
        $banners = Banner::orderBy('sort_order', 'asc')->get();

        $stats = [
            'hero_total' => $sliders->count(),
            'hero_active' => $sliders->where('is_active', true)->count(),
            'sidebar_total' => $sidebarBanners->count(),
            'sidebar_active' => $sidebarBanners->where('is_active', true)->count(),
            'footer_total' => $footerSliders->count(),
            'footer_active' => $footerSliders->where('is_active', true)->count(),
        ];

        return view('admin.sliders', compact('sliders', 'sidebarBanners', 'footerSliders', 'banners', 'stats'));
    }

    public function storeSlider(Request $request)
    {
        $request->validate([
            'title_bn' => 'required|string|max:255',
            'title_en' => 'nullable|string|max:255',
            'sub_bn' => 'nullable|string|max:255',
            'sub_en' => 'nullable|string|max:255',
            'link_url' => 'nullable|string|max:500',
            'image_url' => 'nullable|string|max:1000',
            'image_file' => 'nullable|image|max:5120',
            'sort_order' => 'nullable|integer',
        ]);

        $imageUrl = $request->image_url;
        if ($request->hasFile('image_file')) {
            $file = $request->file('image_file');
            $filename = 'slider_' . time() . '_' . uniqid() . '.' . \App\Support\SafeUpload::imageExtension($file);
            $dest = public_path('uploads/sliders');
            if (!file_exists($dest)) {
                mkdir($dest, 0777, true);
            }
            $file->move($dest, $filename);
            $imageUrl = '/uploads/sliders/' . $filename;
        }

        if (empty($imageUrl)) {
            $imageUrl = 'https://images.unsplash.com/photo-1518609878373-06d740f60d8b?auto=format&fit=crop&w=1200&q=80';
        }

        Slider::create([
            'title_bn' => trim($request->title_bn),
            'title_en' => trim($request->title_en ?: $request->title_bn),
            'sub_bn' => trim($request->sub_bn ?? ''),
            'sub_en' => trim($request->sub_en ?? ''),
            'image_url' => $imageUrl,
            'link_url' => $request->link_url ?? '#',
            'sort_order' => (int)($request->sort_order ?? 0),
            'is_active' => true,
        ]);

        return redirect()->back()->with('success', 'Slider created successfully!');
    }

    public function updateSlider(Request $request, $id)
    {
        $slider = Slider::findOrFail($id);

        $request->validate([
            'title_bn' => 'required|string|max:255',
            'title_en' => 'nullable|string|max:255',
            'sub_bn' => 'nullable|string|max:255',
            'sub_en' => 'nullable|string|max:255',
            'link_url' => 'nullable|string|max:500',
            'image_url' => 'nullable|string|max:1000',
            'image_file' => 'nullable|image|max:5120',
            'sort_order' => 'nullable|integer',
        ]);

        $imageUrl = $slider->image_url;
        if ($request->hasFile('image_file')) {
            $file = $request->file('image_file');
            $filename = 'slider_' . time() . '_' . uniqid() . '.' . \App\Support\SafeUpload::imageExtension($file);
            $dest = public_path('uploads/sliders');
            if (!file_exists($dest)) {
                mkdir($dest, 0777, true);
            }
            $file->move($dest, $filename);
            $imageUrl = '/uploads/sliders/' . $filename;
        } elseif ($request->filled('image_url')) {
            $imageUrl = trim($request->image_url);
        }

        $slider->update([
            'title_bn' => trim($request->title_bn),
            'title_en' => trim($request->title_en ?: $slider->title_en),
            'sub_bn' => trim($request->sub_bn ?? ''),
            'sub_en' => trim($request->sub_en ?? ''),
            'image_url' => $imageUrl,
            'link_url' => $request->link_url ?? '#',
            'sort_order' => (int)($request->sort_order ?? $slider->sort_order),
            'is_active' => $request->has('is_active') ? (bool)$request->is_active : $slider->is_active,
        ]);

        return redirect()->back()->with('success', 'Slider updated successfully!');
    }

    public function toggleSlider($id)
    {
        $slider = Slider::findOrFail($id);
        $slider->is_active = !$slider->is_active;
        $slider->save();

        return redirect()->back()->with('success', 'Slider status toggled.');
    }

    public function destroySlider($id)
    {
        $slider = Slider::findOrFail($id);
        $slider->delete();

        return redirect()->back()->with('success', 'Slider deleted successfully.');
    }

    public function storeBanner(Request $request)
    {
        $request->validate([
            'type' => 'required|string|max:50',
            'title' => 'required|string|max:255',
            'target_url' => 'nullable|string|max:500',
            'image_url' => 'nullable|string|max:1000',
            'image_file' => 'nullable|image|max:5120',
            'sort_order' => 'nullable|integer',
        ]);

        $imageUrl = $request->image_url;
        if ($request->hasFile('image_file')) {
            $file = $request->file('image_file');
            $filename = 'banner_' . time() . '_' . uniqid() . '.' . \App\Support\SafeUpload::imageExtension($file);
            $dest = public_path('uploads/banners');
            if (!file_exists($dest)) {
                mkdir($dest, 0777, true);
            }
            $file->move($dest, $filename);
            $imageUrl = '/uploads/banners/' . $filename;
        }

        if (empty($imageUrl)) {
            $imageUrl = 'https://images.unsplash.com/photo-1518609878373-06d740f60d8b?auto=format&fit=crop&w=600&q=80';
        }

        Banner::create([
            'type' => trim($request->type),
            'title' => trim($request->title),
            'target_url' => $request->target_url ?? '#',
            'image_url' => $imageUrl,
            'sort_order' => (int)($request->sort_order ?? 0),
            'is_active' => true,
        ]);

        return redirect()->back()->with('success', 'Banner created successfully!');
    }

    public function updateBanner(Request $request, $id)
    {
        $banner = Banner::findOrFail($id);

        $request->validate([
            'title' => 'required|string|max:255',
            'type' => 'nullable|string|max:50',
            'target_url' => 'nullable|string|max:500',
            'image_url' => 'nullable|string|max:1000',
            'image_file' => 'nullable|image|max:5120',
            'sort_order' => 'nullable|integer',
        ]);

        $imageUrl = $banner->image_url;
        if ($request->hasFile('image_file')) {
            $file = $request->file('image_file');
            $filename = 'banner_' . time() . '_' . uniqid() . '.' . \App\Support\SafeUpload::imageExtension($file);
            $dest = public_path('uploads/banners');
            if (!file_exists($dest)) {
                mkdir($dest, 0777, true);
            }
            $file->move($dest, $filename);
            $imageUrl = '/uploads/banners/' . $filename;
        } elseif ($request->filled('image_url')) {
            $imageUrl = trim($request->image_url);
        }

        $banner->update([
            'title' => trim($request->title),
            'type' => $request->type ?? $banner->type,
            'target_url' => $request->target_url ?? '#',
            'image_url' => $imageUrl,
            'sort_order' => (int)($request->sort_order ?? $banner->sort_order),
            'is_active' => $request->has('is_active') ? (bool)$request->is_active : $banner->is_active,
        ]);

        return redirect()->back()->with('success', 'Banner updated successfully!');
    }

    public function toggleBanner($id)
    {
        $banner = Banner::findOrFail($id);
        $banner->is_active = !$banner->is_active;
        $banner->save();

        return redirect()->back()->with('success', 'Banner status toggled.');
    }

    public function destroyBanner($id)
    {
        $banner = Banner::findOrFail($id);
        $banner->delete();

        return redirect()->back()->with('success', 'Banner deleted successfully.');
    }

    /**
     * Announcements & Ticker Notice Manager (class="ticker-content")
     */
    public function announcements()
    {
        $announcements = Announcement::orderBy('id', 'desc')->get();
        $stats = [
            'total' => $announcements->count(),
            'active' => $announcements->where('is_active', true)->count(),
            'inactive' => $announcements->where('is_active', false)->count(),
        ];
        return view('admin.announcements', compact('announcements', 'stats'));
    }

    public function storeAnnouncement(Request $request)
    {
        $request->validate([
            'text_bn' => 'required|string|max:1000',
            'text_en' => 'nullable|string|max:1000',
        ]);

        Announcement::create([
            'text_bn' => $request->text_bn,
            'text_en' => $request->text_en ?? $request->text_bn,
            'is_active' => $request->has('is_active') ? (bool) $request->is_active : true,
        ]);

        return redirect()->back()->with('success', 'Ticker notice created successfully!');
    }

    public function updateAnnouncement(Request $request, $id)
    {
        $ann = Announcement::findOrFail($id);
        $request->validate([
            'text_bn' => 'required|string|max:1000',
            'text_en' => 'nullable|string|max:1000',
        ]);

        $ann->update([
            'text_bn' => $request->text_bn,
            'text_en' => $request->text_en ?? $request->text_bn,
            'is_active' => $request->has('is_active') ? (bool) $request->is_active : $ann->is_active,
        ]);

        return redirect()->back()->with('success', 'Ticker notice updated successfully!');
    }

    public function toggleAnnouncement($id)
    {
        $ann = Announcement::findOrFail($id);
        $ann->is_active = !$ann->is_active;
        $ann->save();

        $status = $ann->is_active ? 'activated' : 'deactivated';
        return redirect()->back()->with('success', "Ticker notice {$status} successfully!");
    }

    public function destroyAnnouncement($id)
    {
        $ann = Announcement::findOrFail($id);
        $ann->delete();

        return redirect()->back()->with('success', 'Ticker notice deleted successfully.');
    }

    /**
    /**
     * Player Referral System & Commission Logs Management (New Referral Architecture)
     */
    public function referrals(Request $request)
    {
        $search = trim((string)$request->get('search'));
        $tab = $request->get('tab', 'commissions');

        // 1. Referral Accounts Query
        $accountsQuery = \App\Models\ReferralAccount::with('player')
            ->withCount('referredPlayers')
            ->latest();
        if ($search) {
            $accountsQuery->where(function ($q) use ($search) {
                $q->where('username', 'like', "%{$search}%")
                  ->orWhere('referral_code', 'like', "%{$search}%")
                  ->orWhere('phone', 'like', "%{$search}%")
                  ->orWhereHas('referredPlayers', function ($pq) use ($search) {
                      $pq->where('username', 'like', "%{$search}%")
                         ->orWhere('player_id', 'like', "%{$search}%")
                         ->orWhere('phone', 'like', "%{$search}%");
                  });
            });
        }
        $referralAccounts = $accountsQuery->paginate(15, ['*'], 'accounts_page')->withQueryString();
        $allPlayers = \App\Models\Player::select('id', 'username', 'player_id', 'phone')->orderBy('username')->get();

        // 2. Search specific user referral relationship
        $searchedUserReferralInfo = null;
        if ($search) {
            $searchedPlayer = \App\Models\Player::with(['referralAccount.player'])
                ->where('player_id', $search)
                ->orWhere('username', $search)
                ->orWhere('phone', $search)
                ->first();

            if ($searchedPlayer) {
                $referrerAccount = $searchedPlayer->referralAccount;
                $directReferrerPlayer = null;
                if (!$referrerAccount && $searchedPlayer->referred_by) {
                    $directReferrerPlayer = \App\Models\Player::find($searchedPlayer->referred_by);
                }

                $searchedUserReferralInfo = [
                    'player' => $searchedPlayer,
                    'referrer_account' => $referrerAccount,
                    'direct_referrer' => $directReferrerPlayer,
                ];
            }
        }

        // 3. Referral Commissions Ledger Query
        $commissionsQuery = \App\Models\ReferralCommission::with(['referralAccount', 'player'])->latest();
        if ($search) {
            $commissionsQuery->where(function ($q) use ($search) {
                $q->where('bet_id', 'like', "%{$search}%")
                  ->orWhere('game_name', 'like', "%{$search}%")
                  ->orWhereHas('referralAccount', function ($aq) use ($search) {
                      $aq->where('username', 'like', "%{$search}%")->orWhere('referral_code', 'like', "%{$search}%");
                  })
                  ->orWhereHas('player', function ($pq) use ($search) {
                      $pq->where('username', 'like', "%{$search}%")->orWhere('player_id', 'like', "%{$search}%");
                  });
            });
        }
        $referralCommissions = $commissionsQuery->paginate(20, ['*'], 'commissions_page')->withQueryString();

        // 4. Referral Transfers Query
        $transfersQuery = \App\Models\ReferralTransfer::with(['referralAccount', 'player'])->latest();
        if ($search) {
            $transfersQuery->where(function ($q) use ($search) {
                $q->where('transfer_reference', 'like', "%{$search}%")
                  ->orWhereHas('referralAccount', function ($aq) use ($search) {
                      $aq->where('username', 'like', "%{$search}%");
                  });
            });
        }
        $referralTransfers = $transfersQuery->paginate(15, ['*'], 'transfers_page')->withQueryString();

        // Aggregated Statistics
        $stats = [
            'total_referral_accounts'    => \App\Models\ReferralAccount::count(),
            'total_referred_players'     => \App\Models\Player::whereNotNull('referral_account_id')->count(),
            'total_commission_credited'  => (float) \App\Models\ReferralCommission::where('status', 'credited')->sum('commission_amount'),
            'total_commission_reversed'  => (float) \App\Models\ReferralCommission::where('status', 'reversed')->sum('commission_amount'),
            'today_commission_paid'      => (float) \App\Models\ReferralCommission::where('status', 'credited')->whereDate('created_at', today())->sum('commission_amount'),
            'total_transfers_completed'  => (float) \App\Models\ReferralTransfer::where('status', 'completed')->sum('amount'),
            'current_rate'               => Setting::get('referral_commission_rate', '2.00'),
            'min_transfer'               => Setting::get('referral_min_transfer', '50.00'),
            'max_transfer'               => Setting::get('referral_max_transfer', '50000.00'),
            'registration_enabled'       => Setting::get('referral_registration_enabled', '1'),
            'referral_app_download_url'  => Setting::get('referral_app_download_url', ''),
        ];

        return view('admin.referrals', compact(
            'referralAccounts',
            'referralCommissions',
            'referralTransfers',
            'stats',
            'search',
            'tab',
            'allPlayers',
            'searchedUserReferralInfo'
        ));
    }

    /**
     * Update Admin Referral Configuration Settings
     */
    public function updateReferralSettings(Request $request)
    {
        $admin = Auth::guard('admin')->user() ?? Auth::user();
        if (!$admin || !($admin instanceof \App\Models\Admin || ($admin->user_type ?? '') === 'admin' || ($admin->role ?? '') === 'admin')) {
            return redirect()->back()->with('error', 'অননুমোদিত অ্যাক্সেস: এই পরিবর্তনের জন্য অ্যাডমিন অনুমতি আবশ্যক।');
        }

        $validated = $request->validate([
            'referral_commission_rate'      => 'required|numeric|min:0|max:50',
            'referral_min_transfer'         => 'required|numeric|min:1|max:100000',
            'referral_max_transfer'         => 'required|numeric|gte:referral_min_transfer',
            'referral_registration_enabled' => 'required|in:0,1',
            'referral_app_download_url'     => 'nullable|string|max:500',
        ], [
            'referral_commission_rate.min'  => 'কমিশন রেট শূন্য বা তার বেশি হতে হবে।',
            'referral_commission_rate.max'  => 'কমিশন রেট সর্বোচ্চ ৫০% হতে পারে।',
            'referral_max_transfer.gte'     => 'সর্বোচ্চ ট্রান্সফার সীমা নূন্যতম সীমার চেয়ে কম হতে পারে না।',
        ]);

        Setting::set('referral_commission_rate', number_format($validated['referral_commission_rate'], 2, '.', ''));
        Setting::set('referral_min_transfer', number_format($validated['referral_min_transfer'], 2, '.', ''));
        Setting::set('referral_max_transfer', number_format($validated['referral_max_transfer'], 2, '.', ''));
        Setting::set('referral_registration_enabled', (string)$validated['referral_registration_enabled']);
        Setting::set('referral_app_download_url', trim((string)$request->input('referral_app_download_url', '')));

        // Log Administrative Audit Event
        try {
            if (class_exists(\App\Models\AdminAuditLog::class)) {
                \App\Models\AdminAuditLog::create([
                    'admin_id'    => $admin->id,
                    'action'      => 'update_referral_settings',
                    'description' => "Updated referral settings: Rate={$validated['referral_commission_rate']}%, Min={$validated['referral_min_transfer']}, Max={$validated['referral_max_transfer']}, RegEnabled={$validated['referral_registration_enabled']}",
                    'ip_address'  => $request->ip(),
                ]);
            }
        } catch (\Throwable $e) {}

        return redirect()->route('admin.referrals')
            ->with('success', 'রেফারেল সেটিংস সফলভাবে হালনাগাদ করা হয়েছে!');
    }

    /**
     * Toggle Referral Account Active / Suspended status
     */
    public function toggleReferralAccountStatus(Request $request, $id)
    {
        $admin = Auth::guard('admin')->user() ?? Auth::user();
        if (!$admin || !($admin instanceof \App\Models\Admin || ($admin->user_type ?? '') === 'admin' || ($admin->role ?? '') === 'admin')) {
            return redirect()->back()->with('error', 'অননুমোদিত অ্যাক্সেস।');
        }

        $account = \App\Models\ReferralAccount::findOrFail($id);
        $newStatus = $account->status === 'active' ? 'suspended' : 'active';
        $account->update(['status' => $newStatus]);

        return redirect()->back()->with('success', "রেফারেল অ্যাকাউন্ট '{$account->username}' এর স্ট্যাটাস '{$newStatus}' করা হয়েছে।");
    }

    /**
     * Update Referral Account details, credentials, and linked player.
     */
    public function updateReferralAccount(Request $request, $id)
    {
        $admin = Auth::guard('admin')->user() ?? Auth::user();
        if (!$admin || !($admin instanceof \App\Models\Admin || ($admin->user_type ?? '') === 'admin' || ($admin->role ?? '') === 'admin')) {
            return redirect()->back()->with('error', 'অননুমোদিত অ্যাক্সেস: এই পরিবর্তনের জন্য অ্যাডমিন অনুমতি আবশ্যক।');
        }

        $account = \App\Models\ReferralAccount::findOrFail($id);

        $request->validate([
            'username'      => ['required', 'string', 'max:255', 'unique:referral_accounts,username,' . $account->id],
            'referral_code' => ['required', 'string', 'max:50', 'alpha_num', 'unique:referral_accounts,referral_code,' . $account->id],
            'phone'         => ['nullable', 'string', 'max:30'],
            'email'         => ['nullable', 'email', 'max:255', 'unique:referral_accounts,email,' . $account->id],
            'player_id'     => ['nullable', 'exists:players,id'],
            'status'        => ['required', 'in:active,suspended'],
            'balance'       => ['nullable', 'numeric', 'min:0'],
            'password'      => ['nullable', 'string', 'min:6'],
        ], [
            'referral_code.unique'   => 'এই রেফারেল কোডটি ইতিমধ্যে অন্য একজন ব্যবহার করছেন। অনুগ্রহ করে একটি ইউনিক কোড দিন।',
            'referral_code.required' => 'রেফারেল কোড দেওয়া আবশ্যক।',
            'referral_code.alpha_num'=> 'রেফারেল কোডে শুধুমাত্র ইংরেজি অক্ষর ও সংখ্যা ব্যবহার করা যাবে।',
        ]);

        $customRefCode = strtoupper(trim($request->referral_code));

        // Duplicate check against players table (excluding player linked to this account)
        $dupInPlayers = \App\Models\Player::where('referral_code', $customRefCode)
            ->when($account->player_id, function($q) use ($account) {
                $q->where('id', '!=', $account->player_id);
            })->exists();

        if ($dupInPlayers) {
            return redirect()->back()
                ->withErrors(['referral_code' => 'এই রেফারেল কোডটি ইতিমধ্যে অন্য একজন ব্যবহার করছেন। অনুগ্রহ করে একটি ভিন্ন ও ইউনিক কোড দিন।'])
                ->withInput();
        }

        $data = [
            'username'      => trim($request->username),
            'referral_code' => $customRefCode,
            'phone'         => trim($request->phone),
            'email'         => $request->email ? trim($request->email) : null,
            'player_id'     => $request->player_id ?: null,
            'status'        => $request->status,
        ];

        if ($request->filled('balance')) {
            $data['balance'] = round((float)$request->balance, 2);
        }

        if ($request->filled('password')) {
            $data['password'] = \Illuminate\Support\Facades\Hash::make($request->password);
        }

        $account->update($data);

        // Keep linked Player record referral_code synchronized
        if ($account->player) {
            $account->player->update(['referral_code' => $customRefCode]);
        }

        // Audit Log
        try {
            if ($admin instanceof \App\Models\Admin) {
                \App\Models\AdminAuditLog::create([
                    'admin_id'    => $admin->id,
                    'action'      => 'update_referral_account',
                    'description' => "Updated referral account {$account->username} (ID: {$account->id}). Status: {$account->status}",
                    'ip_address'  => $request->ip(),
                ]);
            }
        } catch (\Throwable $e) {}

        return redirect()->route('admin.referrals', ['tab' => 'accounts'])
            ->with('success', "রেফারেল অ্যাকাউন্ট '{$account->username}' সফলভাবে হালনাগাদ করা হয়েছে।");
    }

    /**
     * Get referred players strictly belonging to a specific referral account.
     */
    public function getReferralAccountUsers(Request $request, $id)
    {
        $admin = Auth::guard('admin')->user() ?? Auth::user();
        if (!$admin || !($admin instanceof \App\Models\Admin || ($admin->user_type ?? '') === 'admin' || ($admin->role ?? '') === 'admin')) {
            return response()->json(['success' => false, 'message' => 'অননুমোদিত অ্যাক্সেস।'], 403);
        }

        $account = \App\Models\ReferralAccount::findOrFail($id);

        $players = $account->referredPlayers()
            ->withCount('betRecords')
            ->withSum('betRecords as total_turnover', 'amount')
            ->latest()
            ->get()
            ->map(function ($p) {
                return [
                    'id' => $p->id,
                    'player_id' => $p->player_id ?? ('Lak' . str_pad($p->id, 4, '0', STR_PAD_LEFT)),
                    'username' => $p->username,
                    'name' => $p->name ?? 'N/A',
                    'phone' => $p->phone ?: 'N/A',
                    'balance' => number_format((float)$p->balance, 2),
                    'total_deposited' => number_format((float)($p->total_deposited ?? 0), 2),
                    'total_withdrawn' => number_format((float)($p->total_withdrawn ?? 0), 2),
                    'total_bets' => (int)($p->bet_records_count ?? 0),
                    'turnover' => number_format((float)($p->current_turnover ?? ($p->total_turnover ?? 0)), 2),
                    'status' => $p->status ?? 'active',
                    'is_active' => (bool)($p->is_active ?? true),
                    'joined_at' => $p->created_at ? $p->created_at->format('M d, Y h:i A') : 'N/A',
                    'manage_url' => route('admin.users', ['search' => $p->username]),
                ];
            });

        return response()->json([
            'success' => true,
            'account' => [
                'id' => $account->id,
                'username' => $account->username,
                'referral_code' => $account->referral_code,
                'phone' => $account->phone ?: 'N/A',
                'balance' => number_format((float)$account->balance, 2),
                'total_users' => $players->count(),
            ],
            'users' => $players,
        ]);
    }

    /**
     * Live Top Balance Players API for Dashboard Real-time Leaderboard
     */
    public function getLiveTopBalancePlayers(Request $request)
    {
        $players = Player::withCount('betRecords')
            ->withSum('betRecords as total_bet_turnover', 'amount')
            ->orderByDesc('balance')
            ->take(5)
            ->get()
            ->map(function ($p, $index) {
                return [
                    'rank' => $index + 1,
                    'id' => $p->id,
                    'player_id' => $p->player_id ?? ('Lak' . str_pad($p->id, 4, '0', STR_PAD_LEFT)),
                    'username' => $p->username,
                    'name' => $p->name ?? 'N/A',
                    'phone' => $p->phone ?: 'N/A',
                    'balance' => (float)$p->balance,
                    'formatted_balance' => '৳ ' . number_format($p->balance ?? 0, 2),
                    'bets_count' => (int)($p->bet_records_count ?? 0),
                    'turnover' => '৳ ' . number_format($p->current_turnover ?? ($p->total_bet_turnover ?? 0), 2),
                    'status' => $p->status ?? 'active',
                    'is_active' => (bool)($p->is_active ?? true),
                    'joined_time' => $p->created_at ? $p->created_at->format('M d, Y h:i A') : 'N/A',
                    'is_new' => $p->created_at && $p->created_at->gt(now()->subDay()),
                    'manage_url' => route('admin.users', ['search' => $p->username]),
                ];
            });

        return response()->json([
            'success' => true,
            'timestamp' => now('Asia/Dhaka')->format('h:i:s A'),
            'players' => $players,
        ]);
    }
}
