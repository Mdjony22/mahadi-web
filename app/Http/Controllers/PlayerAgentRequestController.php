<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use App\Models\Player;
use App\Models\Agent;
use App\Models\PlayerAgentRequest;
use App\Models\ActivityLog;
use App\Models\User;
use App\Models\UserPaymentNumber;
use App\Models\Transaction;
use App\Services\AgentSecurityService;
use App\Services\TelegramService;
use Illuminate\Support\Facades\Hash;

class PlayerAgentRequestController extends Controller
{
    /**
     * Helper to resolve Player model from either 'player' or 'web' guard.
     */
    private function resolvePlayer()
    {
        $player = Auth::guard('player')->user();
        if ($player instanceof Player) {
            return $player;
        }

        // Fallback to web guard only if the authenticated model is an authentic Player
        $webUser = Auth::guard('web')->user();
        if ($webUser instanceof Player) {
            return $webUser;
        }

        if ($webUser && !empty($webUser->username) && !($webUser instanceof \App\Models\Agent) && !($webUser instanceof \App\Models\Admin)) {
            return Player::where('username', $webUser->username)->first();
        }

        return null;
    }

    /**
     * Display Player Agent Request page and request history.
     */
    public function index()
    {
        return redirect()->route('withdraw.index');
    }

    /**
     * AJAX: Verify Agent ID / Code / Username / Phone.
     */
    public function verifyAgent(Request $request)
    {
        $request->validate([
            'agent_identifier' => 'required|string',
        ]);

        $identifier = trim($request->agent_identifier);

        $agent = Agent::where('code', $identifier)
            ->orWhere('username', $identifier)
            ->orWhere('id', $identifier)
            ->orWhere('phone', $identifier)
            ->first();

        if (!$agent) {
            // Also check User with agent profile
            $agentProfile = \App\Models\AgentProfile::where('agent_code', $identifier)->first();
            if ($agentProfile && $agentProfile->user) {
                $agent = Agent::firstOrCreate(
                    ['username' => $agentProfile->user->username],
                    [
                        'name' => $agentProfile->user->name,
                        'phone' => $agentProfile->user->phone ?? '01600000000',
                        'email' => $agentProfile->user->email ?? ($agentProfile->user->username . '@' . (parse_url((string) config('app.url'), PHP_URL_HOST) ?: 'example.com')),
                        'password' => $agentProfile->user->password,
                        'code' => $agentProfile->agent_code,
                        'balance' => $agentProfile->user->wallet->agent_balance ?? 0.00,
                        'commission_rate' => $agentProfile->commission_rate,
                        'is_active' => true,
                        'status' => 'active',
                    ]
                );
            }
        }

        if (!$agent) {
            return response()->json([
                'success' => false,
                'valid' => false,
                'message' => 'Invalid Agent ID! No active agent found with this identifier.',
            ], 404);
        }

        if (!$agent->is_active || $agent->status !== 'active') {
            return response()->json([
                'success' => false,
                'valid' => false,
                'message' => 'The selected agent account is currently inactive or suspended.',
            ], 422);
        }

        return response()->json([
            'success' => true,
            'valid' => true,
            'agent' => [
                'id' => $agent->id,
                'name' => $agent->name,
                'username' => $agent->username,
                'code' => $agent->code,
                'phone' => $agent->phone,
            ],
            'message' => 'Agent verified successfully!',
        ]);
    }

    /**
     * Submit Player to Agent Request.
     */
    public function store(Request $request)
    {
        $player = $this->resolvePlayer();
        if (!$player) {
            if ($request->wantsJson() || $request->ajax() || $request->header('Accept') === 'application/json') {
                return response()->json(['success' => false, 'message' => 'Unauthorized player. Please login.'], 401);
            }
            return redirect()->route('login')->with('error', 'Unauthorized player.');
        }

        $validator = \Illuminate\Support\Facades\Validator::make($request->all(), [
            'agent_id' => 'required|exists:agents,id',
            'amount' => 'required|numeric|min:1',
            'payment_method' => 'nullable|string|max:100',
            'account_number' => 'nullable|string|max:100',
        ]);

        if ($validator->fails()) {
            if ($request->wantsJson() || $request->ajax() || $request->header('Accept') === 'application/json') {
                return response()->json(['success' => false, 'message' => $validator->errors()->first()], 422);
            }
            return redirect()->back()->withErrors($validator)->withInput();
        }

        $agent = Agent::find($request->agent_id);
        if (!$agent || !$agent->is_active || $agent->status !== 'active') {
            if ($request->wantsJson() || $request->ajax() || $request->header('Accept') === 'application/json') {
                return response()->json(['success' => false, 'message' => 'Selected agent is inactive or invalid.'], 422);
            }
            return redirect()->back()->with('error', 'Selected agent is inactive.');
        }

        $amount = (float) $request->amount;
        $paymentMethod = $request->payment_method ?? 'Agent Cash';
        $accountNumber = trim($request->account_number ?? ($player->phone ?? 'Direct Agent'));

        // Validate Bangladeshi mobile number format (017, 013, 014, 019, 015, 016, 018) for mobile banking
        $cleanNumber = preg_replace('/\D/', '', $accountNumber);
        if (str_starts_with($cleanNumber, '880')) {
            $cleanNumber = substr($cleanNumber, 2);
        }
        $isBank = (bool) (stripos($paymentMethod, 'bank') !== false);
        $isAgentCash = (bool) (stripos($paymentMethod, 'agent') !== false || stripos($paymentMethod, 'cash') !== false);

        if (!$isBank && !$isAgentCash && !empty($accountNumber)) {
            if (!preg_match('/^(013|014|015|016|017|018|019)\d{8}$/', $cleanNumber)) {
                $errMsg = 'অ্যাকাউন্ট নম্বরটি সঠিক নয়! মোবাইল নম্বরটি অবশ্যই ১১ ডিজিটের হতে হবে এবং 017, 013, 014, 019, 015, 016, 018 দিয়ে শুরু হতে হবে।';
                if ($request->wantsJson() || $request->ajax() || $request->header('Accept') === 'application/json') {
                    return response()->json(['success' => false, 'message' => $errMsg], 422);
                }
                return redirect()->back()->withInput()->with('error', $errMsg);
            }
        }



        try {
            DB::transaction(function () use ($player, $agent, $amount, $paymentMethod, $accountNumber, &$agentRequest) {
                // Lock player row for update
                $lockedPlayer = Player::where('id', $player->id)->lockForUpdate()->first();

                $withdrawableBalance = $lockedPlayer->getWithdrawableBalance();

                if ($amount > $withdrawableBalance) {
                    throw new \Exception("উইথড্র করার জন্য শুধুমাত্র বেটিং উইনিং ব্যালেন্স উত্তোলনযোগ্য। আপনার বর্তমান উত্তোলনযোগ্য ব্যালেন্স ৳" . number_format($withdrawableBalance, 2) . "।");
                }

                // Deduct amount from player balance and sync
                $newBalance = max(0.00, round((float)$lockedPlayer->balance - $amount, 2));
                $lockedPlayer->balance = $newBalance;
                $lockedPlayer->total_withdrawn = round(((float)($lockedPlayer->total_withdrawn ?? 0.00)) + $amount, 2);
                $lockedPlayer->deductBetWin($amount);
                $lockedPlayer->non_withdrawable_balance = $lockedPlayer->getNonWithdrawableBalance();
                $lockedPlayer->save();

                $reqNo = 'PAR-' . date('Ymd') . '-' . strtoupper(substr(md5(uniqid(mt_rand(), true)), 0, 6));

                $agentRequest = PlayerAgentRequest::create([
                    'request_number' => $reqNo,
                    'player_id' => $lockedPlayer->id,
                    'agent_id' => $agent->id,
                    'amount' => $amount,
                    'payment_method' => $paymentMethod,
                    'account_number' => $accountNumber,
                    'status' => 'pending',
                ]);

                // Record Transaction so player's history always reflects the withdrawal deduction
                Transaction::create([
                    'user_id' => $lockedPlayer->id,
                    'player_id' => $lockedPlayer->id,
                    'type' => 'withdrawal',
                    'amount' => $amount,
                    'balance_after' => $newBalance,
                    'description' => "Agent Cashout Request #{$reqNo} Submitted to Agent (" . ($agent->code ?? $agent->username) . ")",
                    'reference_id' => $reqNo,
                    'status' => 'pending',
                ]);

                // Bind payment number securely to player account
                try {
                    UserPaymentNumber::bindNumber($accountNumber, $lockedPlayer->id, $lockedPlayer->username, $paymentMethod);
                } catch (\Exception $e) {}

                // Record Activity Log
                ActivityLog::log(
                    'Request Created',
                    "Player {$lockedPlayer->username} submitted Agent Withdraw Request #{$reqNo} of {$amount} BDT via {$paymentMethod} ({$accountNumber}) to Agent {$agent->username} ({$agent->code}).",
                    'player',
                    $lockedPlayer->id,
                    $lockedPlayer->name
                );

                // Analyze security signals
                AgentSecurityService::analyzePlayerAgentRequest($agentRequest);
            });

            // Send Real-Time Telegram Alert to Admin & FCM Push to Specific Agent
            if (isset($agentRequest) && $agentRequest instanceof PlayerAgentRequest) {
                TelegramService::sendPlayerAgentWithdrawalNotification($agentRequest);
                \App\Services\FirebaseService::sendAgentWithdrawPushToAgent($agentRequest);
            }

            if ($request->wantsJson() || $request->ajax() || $request->header('Accept') === 'application/json') {
                return response()->json([
                    'success' => true,
                    'message' => 'Agent withdraw request submitted successfully with Pending status.',
                    'request' => $agentRequest,
                ]);
            }

            return redirect()->back()->with('success', 'Agent Withdraw Request submitted successfully! Status: Pending.');
        } catch (\Exception $e) {
            if ($request->wantsJson() || $request->ajax() || $request->header('Accept') === 'application/json') {
                return response()->json(['success' => false, 'message' => \App\Support\SafeError::message($e)], 422);
            }
            return redirect()->back()->with('error', \App\Support\SafeError::message($e));
        }
    }

    /**
     * Player cancels Pending request.
     */
    public function cancel(Request $request, $id)
    {
        $player = $this->resolvePlayer();
        if (!$player) {
            if ($request->wantsJson() || $request->ajax() || $request->header('Accept') === 'application/json') {
                return response()->json(['success' => false, 'message' => 'Unauthorized.'], 401);
            }
            return redirect()->route('login')->with('error', 'Unauthorized.');
        }

        $authUser = Auth::guard('player')->user() ?? Auth::user();

        try {
            DB::transaction(function () use ($player, $authUser, $id) {
                $agentRequest = PlayerAgentRequest::where('id', $id)->lockForUpdate()->firstOrFail();

                // Flexible player authorization check
                $isPlayerOwner = ($agentRequest->player_id == $player->id);
                if (!$isPlayerOwner && $authUser && isset($authUser->id)) {
                    $isPlayerOwner = ($agentRequest->player_id == $authUser->id);
                }
                if (!$isPlayerOwner && $agentRequest->player) {
                    $isPlayerOwner = ($agentRequest->player->username === $player->username);
                }
                if (!$isPlayerOwner) {
                    throw new \Exception('Unauthorized: You can only cancel your own withdrawal requests.');
                }

                if ($agentRequest->status !== 'pending') {
                    throw new \Exception('Request cannot be cancelled because its status is already ' . ucfirst($agentRequest->status) . '.');
                }

                // Lock player row to refund balance atomically
                $lockedPlayer = Player::where('id', $player->id)->lockForUpdate()->first();
                if (!$lockedPlayer && $agentRequest->player) {
                    $lockedPlayer = Player::where('username', $agentRequest->player->username)->lockForUpdate()->first();
                }
                if (!$lockedPlayer) {
                    throw new \Exception('Cannot cancel request: Player record not found. Refund aborted safely.');
                }

                $lockedPlayer->balance = round(((float)$lockedPlayer->balance) + (float)$agentRequest->amount, 2);
                $lockedPlayer->total_withdrawn = max(0.00, round(((float)($lockedPlayer->total_withdrawn ?? 0)) - (float)$agentRequest->amount, 2));
                $lockedPlayer->restoreBetWin((float)$agentRequest->amount);
                $lockedPlayer->non_withdrawable_balance = $lockedPlayer->getNonWithdrawableBalance();
                $lockedPlayer->save();

                $agentRequest->status = 'cancelled';
                $agentRequest->cancelled_at = now();
                $agentRequest->save();

                // Record Transaction so player's user history clearly shows the refund
                Transaction::create([
                    'user_id' => $lockedPlayer->id,
                    'player_id' => $lockedPlayer->id,
                    'type' => 'refund',
                    'amount' => $agentRequest->amount,
                    'balance_after' => $lockedPlayer->balance,
                    'description' => "Agent Cashout Request #{$agentRequest->request_number} Cancelled & Refunded",
                    'reference_id' => $agentRequest->request_number,
                    'status' => 'completed',
                ]);

                // Record Activity Log
                ActivityLog::log(
                    'Cancelled',
                    "Player {$lockedPlayer->username} cancelled Request #{$agentRequest->request_number}. Amount {$agentRequest->amount} BDT refunded.",
                    'player',
                    $lockedPlayer->id,
                    $lockedPlayer->name
                );
            });

            if ($request->wantsJson() || $request->ajax() || $request->header('Accept') === 'application/json') {
                return response()->json([
                    'success' => true,
                    'message' => 'Request cancelled and amount refunded to your account successfully.',
                ]);
            }

            return redirect()->back()->with('success', 'Request cancelled and amount refunded to your account successfully.');
        } catch (\Exception $e) {
            if ($request->wantsJson() || $request->ajax() || $request->header('Accept') === 'application/json') {
                return response()->json(['success' => false, 'message' => \App\Support\SafeError::message($e)], 422);
            }
            return redirect()->back()->with('error', \App\Support\SafeError::message($e));
        }
    }
}
