<?php

namespace App\Http\Controllers;

use App\Models\Player;
use App\Models\User;
use App\Models\BetRecord;
use App\Models\Game;
use App\Models\GameProvider;
use App\Services\SoftApiService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;

class AdminNineWicketController extends Controller
{
    /**
     * Display 9Wicket Sportsbook Admin Dashboard & Transactions.
     */
    public function index(Request $request)
    {
        $selectedUserId = $request->get('user_id');
        $search = trim($request->get('search', ''));
        $from = $request->get('from');
        $to = $request->get('to');
        $status = $request->get('status');
        $page = max(1, (int)$request->get('page', 1));
        $pageSize = min(100, max(10, (int)$request->get('page_size', 50)));

        $selectedUser = null;
        if (!empty($selectedUserId)) {
            $selectedUser = User::find((int)$selectedUserId);
        } elseif (!empty($search)) {
            $selectedUser = User::where('username', 'like', "%{$search}%")
                ->orWhere('id', $search)
                ->orWhere('phone', 'like', "%{$search}%")
                ->orWhere('email', 'like', "%{$search}%")
                ->first();
        }

        // Default to first active player if none explicitly selected
        if (!$selectedUser) {
            $selectedUser = Player::latest()->first() ?? User::latest()->first();
        }

        $apiTransactions = [];
        $apiResponse = null;

        if ($selectedUser) {
            $apiResponse = SoftApiService::getNineWicketTransactions(
                $selectedUser->id,
                $from,
                $to,
                $status,
                $page,
                $pageSize
            );
            if ($apiResponse['success']) {
                $apiTransactions = $apiResponse['records'] ?? [];
            }
        }

        // Local BetRecords for 9Wicket audit
        $localBetRecordsQuery = BetRecord::with('user')
            ->where(function ($q) {
                $q->where('game_name', 'like', '%9Wicket%')
                  ->orWhere('game_name', 'like', '%9W%')
                  ->orWhere('game_uid', '9W')
                  ->orWhere('game_uid', '737')
                  ->orWhereHas('game', function ($gq) {
                      $gq->where('provider', 'like', '%9Wicket%')
                         ->orWhere('name', 'like', '%9Wicket%');
                  });
            });

        if ($selectedUser) {
            $localBetRecordsQuery->where('user_id', $selectedUser->id);
        }

        if (!empty($status)) {
            $localBetRecordsQuery->where('status', $status);
        }

        $localBetRecords = $localBetRecordsQuery->latest()->paginate($pageSize)->withQueryString();

        // 9Wicket Game & Provider Info
        $nineWicketProvider = GameProvider::where('name', 'like', '%9Wicket%')
            ->orWhere('brand_id', 'like', '%9W%')
            ->first();

        $nineWicketGame = Game::where('provider', 'like', '%9Wicket%')
            ->orWhere('name', 'like', '%9Wicket%')
            ->orWhere('game_code', '9W')
            ->orWhere('game_uid', '9W')
            ->first();

        $ggrWallet = SoftApiService::getGgrBalance();
        $apiConfig = SoftApiService::getConfig();

        // Statistics
        $stats = [
            'total_local_bets'   => BetRecord::where('game_name', 'like', '%9Wicket%')->count(),
            'settled_local_bets' => BetRecord::where('game_name', 'like', '%9Wicket%')->where('status', 'settled')->count(),
            'total_players'      => Player::count(),
            'ggr_balance'        => $ggrWallet['wallet'] ?? 0.00,
            'api_connected'      => !empty($apiConfig['api_token']) && !empty($apiConfig['api_secret']),
        ];

        // Players dropdown list
        $playersList = Player::orderBy('username')
            ->limit(100)
            ->get(['id', 'username', 'name', 'phone', 'email']);

        return view('admin.9wicket.index', compact(
            'selectedUser',
            'apiTransactions',
            'apiResponse',
            'localBetRecords',
            'nineWicketProvider',
            'nineWicketGame',
            'ggrWallet',
            'apiConfig',
            'stats',
            'playersList',
            'search',
            'from',
            'to',
            'status',
            'page',
            'pageSize'
        ));
    }

    /**
     * AJAX Endpoint to fetch 9Wicket transactions for a specific player.
     */
    public function playerTransactions(Request $request, $userId)
    {
        $user = User::findOrFail((int)$userId);
        $from = $request->get('from');
        $to = $request->get('to');
        $status = $request->get('status');
        $page = max(1, (int)$request->get('page', 1));
        $pageSize = min(200, max(10, (int)$request->get('page_size', 50)));

        $result = SoftApiService::getNineWicketTransactions($user->id, $from, $to, $status, $page, $pageSize);

        return response()->json([
            'success' => $result['success'] ?? false,
            'user'    => [
                'id'       => $user->id,
                'name'     => $user->name ?? $user->username,
                'username' => $user->username,
                'balance'  => (float)($user->wallet->balance ?? ($user->balance ?? 0)),
            ],
            'data'    => $result,
        ]);
    }
}
