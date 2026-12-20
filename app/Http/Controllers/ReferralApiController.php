<?php

namespace App\Http\Controllers;

use App\Models\Player;
use App\Models\ReferralAccount;
use App\Models\ReferralCommission;
use App\Models\ReferralTransfer;
use App\Services\ReferralCommissionService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Str;

class ReferralApiController extends Controller
{
    protected ReferralCommissionService $referralService;

    public function __construct(ReferralCommissionService $referralService)
    {
        $this->referralService = $referralService;
    }

    /**
     * Resolve current authenticated referral account.
     */
    protected function getReferralAccount(): ?ReferralAccount
    {
        return Auth::guard('referral')->user();
    }

    /**
     * POST /api/referral/register
     */
    public function register(Request $request): JsonResponse
    {
        if (!$this->referralService->isRegistrationEnabled()) {
            return response()->json([
                'success' => false,
                'message' => 'New referral registration is currently disabled by administrator.',
            ], 403);
        }

        $request->validate([
            'username' => 'required|string|min:3|max:50|alpha_dash|unique:referral_accounts,username',
            'password' => 'required|string|min:6|confirmed',
            'phone'    => 'nullable|string|max:20',
            'email'    => 'nullable|email|max:255',
            'player_identifier' => 'nullable|string',
            'player_password'   => 'nullable|string',
        ]);

        $linkedPlayer = null;

        if (Auth::guard('player')->check()) {
            $candidate = Auth::guard('player')->user();
            if (!ReferralAccount::where('player_id', $candidate->id)->exists()) {
                $linkedPlayer = $candidate;
            }
        } elseif ($request->filled('player_identifier') && $request->filled('player_password')) {
            $ident = trim($request->player_identifier);
            $candidatePlayer = Player::where('username', $ident)
                ->orWhere('player_id', $ident)
                ->orWhere('phone', $ident)
                ->first();

            if ($candidatePlayer && Hash::check($request->player_password, $candidatePlayer->password)) {
                if (ReferralAccount::where('player_id', $candidatePlayer->id)->exists()) {
                    return response()->json([
                        'success' => false,
                        'message' => 'That gaming player account is already linked to another referral account.',
                    ], 422);
                }
                $linkedPlayer = $candidatePlayer;
            } else {
                return response()->json([
                    'success' => false,
                    'message' => 'Invalid player account verification credentials.',
                ], 422);
            }
        }

        $referralCode = ReferralAccount::generateUniqueCode();

        $account = ReferralAccount::create([
            'player_id'         => $linkedPlayer ? $linkedPlayer->id : null,
            'username'          => strtolower(trim($request->username)),
            'password'          => Hash::make($request->password),
            'referral_code'     => $referralCode,
            'phone'             => $request->filled('phone') ? trim($request->phone) : ($linkedPlayer ? $linkedPlayer->phone : null),
            'email'             => $request->filled('email') ? trim($request->email) : ($linkedPlayer ? $linkedPlayer->email : null),
            'balance'           => 0.00,
            'total_earned'      => 0.00,
            'total_transferred' => 0.00,
            'status'            => 'active',
            'last_login_at'     => now(),
            'last_login_ip'     => $request->ip(),
        ]);

        if ($linkedPlayer && empty($linkedPlayer->referral_account_id)) {
            $linkedPlayer->update(['referral_account_id' => $account->id]);
        }

        Auth::guard('referral')->login($account);
        $request->session()->regenerate();

        return response()->json([
            'success' => true,
            'message' => 'Referral account created successfully.',
            'data'    => [
                'id'            => $account->id,
                'username'      => $account->username,
                'referral_code' => $account->referral_code,
                'referral_link' => $account->referral_link,
                'has_linked_player' => !empty($account->player_id),
            ],
        ], 201);
    }

    /**
     * POST /api/referral/login
     */
    public function login(Request $request): JsonResponse
    {
        $request->validate([
            'username' => 'required|string',
            'password' => 'required|string',
        ]);

        $throttleKey = Str::transliterate(Str::lower($request->input('username')) . '|' . $request->ip());

        if (RateLimiter::tooManyAttempts($throttleKey, 5)) {
            $seconds = RateLimiter::availableIn($throttleKey);
            return response()->json([
                'success' => false,
                'message' => "Too many login attempts. Please try again in {$seconds} seconds.",
            ], 429);
        }

        if (Auth::guard('referral')->attempt([
            'username' => strtolower(trim($request->username)),
            'password' => $request->password,
        ], $request->boolean('remember'))) {
            RateLimiter::clear($throttleKey);

            $account = Auth::guard('referral')->user();

            if (!$account->isActive()) {
                Auth::guard('referral')->logout();
                return response()->json([
                    'success' => false,
                    'message' => 'Your referral account is suspended. Please contact administrator.',
                ], 403);
            }

            $account->update([
                'last_login_at' => now(),
                'last_login_ip' => $request->ip(),
            ]);

            $request->session()->regenerate();

            return response()->json([
                'success' => true,
                'message' => 'Logged in successfully.',
                'data'    => [
                    'id'            => $account->id,
                    'username'      => $account->username,
                    'referral_code' => $account->referral_code,
                    'balance'       => (float)$account->balance,
                    'referral_link' => $account->referral_link,
                ],
            ]);
        }

        RateLimiter::hit($throttleKey, 60);

        return response()->json([
            'success' => false,
            'message' => 'Invalid username or password.',
        ], 401);
    }

    /**
     * POST /api/referral/logout
     */
    public function logout(Request $request): JsonResponse
    {
        Auth::guard('referral')->logout();

        if ($request->hasSession()) {
            $request->session()->forget([
                'referral_account_id',
                'referral_code',
                'referral_username',
            ]);

            // Isolated logout: only rotate session if no other portal guard (admin, agent, player) is logged in
            $otherGuardsActive = Auth::guard('admin')->check() || Auth::guard('agent')->check() || Auth::guard('player')->check();
            if (!$otherGuardsActive) {
                $request->session()->regenerate();
            }
        }

        return response()->json([
            'success' => true,
            'message' => 'Logged out successfully.',
        ]);
    }

    /**
     * GET /api/referral/me
     */
    public function me(): JsonResponse
    {
        $account = $this->getReferralAccount();
        if (!$account) {
            return response()->json(['success' => false, 'message' => 'Unauthenticated.'], 401);
        }

        return response()->json([
            'success' => true,
            'data'    => [
                'id'            => $account->id,
                'username'      => $account->username,
                'referral_code' => $account->referral_code,
                'referral_link' => $account->referral_link,
                'balance'       => (float)$account->balance,
                'total_earned'  => (float)$account->total_earned,
                'total_transferred' => (float)$account->total_transferred,
                'has_linked_player' => !empty($account->player_id),
                'linked_player_username' => $account->player ? $account->player->username : null,
                'linked_player_lak_id'   => $account->player ? $account->player->player_id : null,
                'status'        => $account->status,
            ],
        ]);
    }

    /**
     * GET /api/referral/dashboard
     */
    public function dashboard(): JsonResponse
    {
        $account = $this->getReferralAccount();
        if (!$account) {
            return response()->json(['success' => false, 'message' => 'Unauthenticated.'], 401);
        }

        return response()->json([
            'success' => true,
            'data'    => [
                'account' => [
                    'id'            => $account->id,
                    'username'      => $account->username,
                    'referral_code' => $account->referral_code,
                    'referral_link' => $account->referral_link,
                    'has_linked_player' => !empty($account->player_id),
                    'linked_player' => $account->player ? [
                        'id'        => $account->player->id,
                        'username'  => $account->player->username,
                        'player_id' => $account->player->player_id,
                        'balance'   => (float)$account->player->balance,
                    ] : null,
                ],
                'overview' => [
                    'total_referred_players' => $account->referredPlayers()->count(),
                    'total_valid_bets'       => $account->valid_referred_bets_count,
                    'total_earnings'         => (float)$account->total_earned,
                    'available_balance'      => (float)$account->balance,
                    'today_earnings'         => $account->today_earnings,
                    'this_week_earnings'     => $account->this_week_earnings,
                    'this_month_earnings'    => $account->this_month_earnings,
                    'last_month_earnings'    => $account->last_month_earnings,
                ],
                'configuration' => [
                    'commission_rate'        => $this->referralService->getCommissionPercentage(),
                    'min_transfer_amount'    => $this->referralService->getMinTransferLimit(),
                    'max_transfer_amount'    => $this->referralService->getMaxTransferLimit(),
                ],
            ],
        ]);
    }

    /**
     * GET /api/referral/commissions
     */
    public function commissions(Request $request): JsonResponse
    {
        $account = $this->getReferralAccount();
        if (!$account) {
            return response()->json(['success' => false, 'message' => 'Unauthenticated.'], 401);
        }

        $query = $account->commissions()->with('player')->latest();

        if ($request->filled('status')) {
            $query->where('status', $request->status);
        }

        $commissions = $query->paginate($request->integer('per_page', 20));

        $data = $commissions->through(function ($item) {
            return [
                'id'                => $item->id,
                'bet_id'            => $item->bet_id,
                'game_name'         => $item->game_name,
                'bet_amount'        => (float)$item->bet_amount,
                'commission_rate'   => (float)$item->commission_rate,
                'commission_amount' => (float)$item->commission_amount,
                'status'            => $item->status,
                'player_reference'  => $item->player ? ($item->player->player_id ?: ('User #' . $item->player->id)) : 'Unknown',
                'created_at'        => $item->created_at?->toIso8601String(),
                'reversed_at'       => $item->reversed_at?->toIso8601String(),
            ];
        });

        return response()->json([
            'success' => true,
            'data'    => $data,
        ]);
    }

    /**
     * GET /api/referral/transfers
     */
    public function transfers(Request $request): JsonResponse
    {
        $account = $this->getReferralAccount();
        if (!$account) {
            return response()->json(['success' => false, 'message' => 'Unauthenticated.'], 401);
        }

        $transfers = $account->transfers()->with('player')->latest()->paginate($request->integer('per_page', 20));

        $data = $transfers->through(function ($item) {
            return [
                'id'                 => $item->id,
                'transfer_reference' => $item->transfer_reference,
                'amount'             => (float)$item->amount,
                'balance_before'     => (float)$item->balance_before,
                'balance_after'      => (float)$item->balance_after,
                'destination_player' => $item->player ? ($item->player->player_id ?: $item->player->username) : 'N/A',
                'status'             => $item->status,
                'created_at'         => $item->created_at?->toIso8601String(),
            ];
        });

        return response()->json([
            'success' => true,
            'data'    => $data,
        ]);
    }

    /**
     * POST|GET /api/referral/search-user
     */
    public function searchUser(Request $request): JsonResponse
    {
        $account = $this->getReferralAccount();
        if (!$account) {
            return response()->json(['success' => false, 'message' => 'Unauthenticated.'], 401);
        }

        $query = trim((string)$request->input('query', $request->input('identifier', '')));
        if ($query === '') {
            return response()->json([
                'success' => false,
                'message' => 'Please provide User ID, Username or Phone number to search.',
            ], 422);
        }

        $player = $this->referralService->findRecipientPlayer($query);

        if (!$player) {
            return response()->json([
                'success' => false,
                'message' => 'User not found.',
            ], 404);
        }

        if (!$player->is_active || ($player->status && $player->status !== 'active')) {
            return response()->json([
                'success' => false,
                'message' => 'This user account is not active.',
            ], 422);
        }

        return response()->json([
            'success' => true,
            'message' => 'User identified successfully.',
            'data'    => $this->referralService->formatRecipientInfo($player),
        ]);
    }

    /**
     * POST /api/referral/transfer
     */
    public function transfer(Request $request): JsonResponse
    {
        $account = $this->getReferralAccount();
        if (!$account) {
            return response()->json(['success' => false, 'message' => 'Unauthenticated.'], 401);
        }

        $min = $this->referralService->getMinTransferLimit();
        $max = $this->referralService->getMaxTransferLimit();

        $request->validate([
            'recipient_identifier' => 'nullable|string',
            'player_id'            => 'nullable|string',
            'amount'               => ['required', 'numeric', "min:{$min}", "max:{$max}"],
        ]);

        $amount = (float) $request->amount;

        if ((float)$account->balance < $amount) {
            return response()->json([
                'success' => false,
                'message' => 'Insufficient referral balance.',
            ], 422);
        }

        $identifier = $request->input('recipient_identifier', $request->input('player_id'));
        $recipient = null;

        if (!empty($identifier)) {
            $recipient = $this->referralService->findRecipientPlayer((string)$identifier);
            if (!$recipient) {
                return response()->json([
                    'success' => false,
                    'message' => 'Recipient user not found.',
                ], 404);
            }
        } elseif (!empty($account->player_id)) {
            $recipient = $account->player;
        }

        if (!$recipient) {
            return response()->json([
                'success' => false,
                'message' => 'Recipient user not specified or not found.',
            ], 422);
        }

        if (!$recipient->is_active || ($recipient->status && $recipient->status !== 'active')) {
            return response()->json([
                'success' => false,
                'message' => 'Recipient user account is not active.',
            ], 422);
        }

        try {
            $transfer = $this->referralService->transferToPlayerAccount($account, $amount, $request->ip(), $recipient);

            return response()->json([
                'success' => true,
                'message' => 'Transfer completed successfully.',
                'data'    => [
                    'transfer_reference' => $transfer->transfer_reference,
                    'amount'             => (float)$transfer->amount,
                    'new_balance'        => (float)$transfer->balance_after,
                    'player_balance'     => (float)$transfer->player_balance_after,
                    'recipient'          => [
                        'id'        => $recipient->id,
                        'player_id' => $recipient->player_id,
                        'username'  => $recipient->username,
                    ],
                    'created_at'         => $transfer->created_at->toIso8601String(),
                ],
            ]);
        } catch (\Throwable $e) {
            return response()->json([
                'success' => false,
                'message' => \App\Support\SafeError::message($e),
            ], 422);
        }
    }
}
