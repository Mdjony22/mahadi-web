<?php

namespace App\Http\Controllers;

use App\Models\Game;
use App\Models\User;
use App\Services\GameLaunchService;
use App\Services\SoftApiService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class NineWicketController extends Controller
{
    /**
     * Display 9Wicket Sportsbook player lobby & launcher page.
     */
    public function index(Request $request)
    {
        $user = Auth::guard('player')->user() ?? Auth::user();

        // Resolve or create 9Wicket Sports Game model
        $game = Game::where('game_uid', '9W')
            ->orWhere('game_code', '9W')
            ->orWhere('provider', 'like', '%9Wicket%')
            ->orWhere('name', 'like', '%9Wicket%')
            ->first();

        if (!$game) {
            return redirect()->route('home')->with('error', '9Wicket Sportsbook is currently offline or not configured.');
        }

        $balance = 0.00;
        $recentTransactions = [];

        if ($user) {
            $balance = (float)($user->wallet->balance ?? ($user->balance ?? 0.00));

            $apiRes = SoftApiService::getNineWicketTransactions($user->id, null, null, null, 1, 10);
            if ($apiRes['success']) {
                $recentTransactions = $apiRes['records'] ?? [];
            }
        }

        return view('9wicket.index', compact('game', 'user', 'balance', 'recentTransactions'));
    }

    /**
     * Display Player's 9Wicket Sportsbook Betting History.
     */
    public function history(Request $request)
    {
        $user = Auth::guard('player')->user() ?? Auth::user();

        if (!$user) {
            return redirect()->route('login')->with('error', 'Please login to view your 9Wicket betting history.');
        }

        $from = $request->get('from');
        $to = $request->get('to');
        $status = $request->get('status'); // open|settled|all
        $page = max(1, (int)$request->get('page', 1));
        $pageSize = min(100, max(10, (int)$request->get('page_size', 50)));

        $apiRes = SoftApiService::getNineWicketTransactions(
            $user->id,
            $from,
            $to,
            $status === 'all' ? null : $status,
            $page,
            $pageSize
        );

        $transactions = $apiRes['records'] ?? [];
        $total = $apiRes['total'] ?? count($transactions);
        $balance = (float)($user->wallet->balance ?? ($user->balance ?? 0.00));

        if ($request->wantsJson() || $request->ajax()) {
            return response()->json([
                'success'      => true,
                'transactions' => $transactions,
                'total'        => $total,
                'page'         => $page,
                'page_size'    => $pageSize,
            ]);
        }

        return view('9wicket.history', compact(
            'user',
            'balance',
            'transactions',
            'total',
            'from',
            'to',
            'status',
            'page',
            'pageSize'
        ));
    }

    /**
     * JSON Endpoint for Player's 9Wicket Transactions.
     */
    public function getTransactions(Request $request)
    {
        $user = Auth::guard('player')->user() ?? Auth::user();

        if (!$user) {
            return response()->json([
                'success' => false,
                'message' => 'Unauthenticated',
                'records' => [],
            ], 401);
        }

        $from = $request->get('from');
        $to = $request->get('to');
        $status = $request->get('status');
        $page = max(1, (int)$request->get('page', 1));
        $pageSize = min(100, max(10, (int)$request->get('page_size', 50)));

        $result = SoftApiService::getNineWicketTransactions(
            $user->id,
            $from,
            $to,
            $status === 'all' ? null : $status,
            $page,
            $pageSize
        );

        return response()->json($result);
    }
}
