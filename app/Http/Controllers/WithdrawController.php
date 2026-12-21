<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Models\WithdrawMethod;
use App\Models\WithdrawalRequest;
use App\Models\Transaction;
use App\Models\Notification;
use App\Models\Player;
use App\Models\PlayerAgentRequest;
use App\Models\UserPaymentNumber;
use App\Services\TelegramService;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

class WithdrawController extends Controller
{
    private function resolvePlayer()
    {
        $authUser = Auth::guard('player')->user() ?? Auth::user();
        if (!$authUser) {
            return null;
        }

        if ($authUser instanceof Player) {
            return $authUser;
        }

        return Player::where('username', $authUser->username)->first();
    }

    public function index()
    {
        $player = $this->resolvePlayer();
        if (!$player) {
            return redirect()->route('login');
        }

        if (($player->status ?? 'active') !== 'active' || !($player->is_active ?? true)) {
            return redirect()->back()->with('error', 'আপনার অ্যাকাউন্টটি বর্তমানে নিষ্ক্রিয় বা স্থগিত। অনুগ্রহ করে সাপোর্টে যোগাযোগ করুন।');
        }

        $user = $player;
        $methods = WithdrawMethod::where('is_active', true)->get();
        $withdrawals = WithdrawalRequest::where('player_id', $player->id)->latest()->paginate(10);
        
        $pendingTotal = (float) WithdrawalRequest::where('player_id', $player->id)->where('status', 'pending')->sum('amount');
        $completedTotal = (float) WithdrawalRequest::where('player_id', $player->id)->where('status', 'approved')->sum('amount');

        // Fetch Agent Withdrawal Requests for this player
        $agentRequests = PlayerAgentRequest::with('agent')
            ->where('player_id', $player->id)
            ->latest()
            ->get();

        return view('withdraw', compact('user', 'methods', 'withdrawals', 'pendingTotal', 'completedTotal', 'agentRequests'));
    }

    public function store(Request $request)
    {
        $player = $this->resolvePlayer();
        if (!$player) {
            return redirect()->route('login');
        }

        if (($player->status ?? 'active') !== 'active' || !($player->is_active ?? true)) {
            return redirect()->back()->with('error', 'আপনার অ্যাকাউন্টটি বর্তমানে নিষ্ক্রিয় বা স্থগিত। অনুগ্রহ করে সাপোর্টে যোগাযোগ করুন।');
        }

        // Automatic withdrawal mode active: manual withdrawal requests are not accepted
        if (\App\Services\MhPay\MhPayConfig::withdrawAutomaticActive()) {
            return redirect()->back()->with('error', 'ম্যানুয়াল পেমেন্ট বর্তমানে বন্ধ। অনুগ্রহ করে অটোমেটিক পেমেন্ট ব্যবহার করুন। (Manual payment is currently disabled.)');
        }

        if (!$player->isPhoneVerified()) {
            $msg = 'উইথড্র করার আগে আপনার ফোন নম্বর ভেরিফাই করা আবশ্যক। অনুগ্রহ করে আপনার প্রোফাইল বা সিকিউরিটি সেটিংস থেকে ফোন নম্বর ভেরিফাই করুন।';
            if ($request->expectsJson() || $request->isJson() || $request->ajax()) {
                return response()->json(['success' => false, 'requires_phone_verification' => true, 'message' => $msg], 403);
            }
            return redirect()->route('profile.index')->with('error', $msg);
        }

        $request->validate([
            'payment_method' => 'required|string',
            'account_number' => 'required|string|max:50',
            'amount' => 'required|numeric|min:1',
        ]);

        $cleanNumber = preg_replace('/\D/', '', $request->account_number);
        if (str_starts_with($cleanNumber, '880')) {
            $cleanNumber = substr($cleanNumber, 2);
        }
        $isBank = (bool) (stripos($request->payment_method, 'bank') !== false);

        if (!$isBank) {
            if (strlen($cleanNumber) < 8 || strlen($cleanNumber) > 16) {
                return redirect()->back()->withInput()->with('error', 'অ্যাকাউন্ট নম্বরটি সঠিক নয়! সঠিক মোবাইল নম্বর প্রদান করুন (যেমন: 01xxxxxxxxx)।');
            }
        }

        $method = WithdrawMethod::where('name', $request->payment_method)->where('is_active', true)->first();
        if (!$method) {
            // Unknown/inactive methods previously skipped min/max limits and charges
            return redirect()->back()->withInput()->with('error', 'নির্বাচিত পেমেন্ট মেথডটি সক্রিয় নয়। (Selected payment method is not available.)');
        }
        $amount = round((float) $request->amount, 2);
        if ($amount < $method->min_amount || $amount > $method->max_amount) {
            return redirect()->back()->with('error', "Amount must be between {$method->min_amount} and {$method->max_amount}.");
        }
        $charge = round(($amount * ($method->charge_percentage / 100)) + $method->charge_fixed, 2);

        $netAmount = round(max(0, $amount - $charge), 2);
        if ($netAmount <= 0) {
            return redirect()->back()->withInput()->with('error', 'উইথড্রয়ালের পরিমাণ চার্জের চেয়ে বেশি হতে হবে। (Withdrawal amount must exceed the processing fee.)');
        }

        $withdrawable = $player->getWithdrawableBalance();
        if ($amount > $withdrawable) {
            $nonWithdrawable = (float)($player->non_withdrawable_balance ?? 0.00);
            return redirect()->back()->with('error', "উইথড্র করার জন্য আপনার উপলব্ধ ব্যালেন্স ৳" . number_format($withdrawable, 2) . "। নন-উইথড্রয়েবল ফান্ড: ৳" . number_format($nonWithdrawable, 2));
        }

        DB::beginTransaction();
        try {
            $playerLocked = Player::where('id', $player->id)->lockForUpdate()->firstOrFail();

            $lockedWithdrawable = $playerLocked->getWithdrawableBalance();
            if ($amount > $lockedWithdrawable) {
                DB::rollBack();
                return redirect()->back()->with('error', "উইথড্র করার জন্য আপনার উপলব্ধ ব্যালেন্স ৳" . number_format($lockedWithdrawable, 2) . "।");
            }

            // Deduct balance directly from Player account
            $newBalance = max(0, round((float)$playerLocked->balance - $amount, 2));
            $playerLocked->balance = $newBalance;
            $playerLocked->total_withdrawn = round(((float)$playerLocked->total_withdrawn) + $amount, 2);
            $playerLocked->deductBetWin($amount);
            $playerLocked->non_withdrawable_balance = $playerLocked->getNonWithdrawableBalance();
            $playerLocked->save();

            // Create Withdrawal Request
            $withdrawReq = WithdrawalRequest::create([
                'player_id' => $playerLocked->id,
                'user_id' => $playerLocked->id,
                'payment_method' => $request->payment_method,
                'account_number' => $request->account_number,
                'amount' => $amount,
                'charge' => $charge,
                'net_amount' => $netAmount,
                'status' => 'pending',
            ]);

            try {
                UserPaymentNumber::bindNumber($request->account_number, $playerLocked->id, $playerLocked->username, $request->payment_method);
            } catch (\Exception $e) {}

            // Create Transaction record in general financial audit ledger
            Transaction::create([
                'player_id' => $playerLocked->id,
                'user_id' => $playerLocked->id,
                'type' => 'withdrawal',
                'amount' => $amount,
                'balance_after' => $newBalance,
                'description' => "Withdrawal request via {$request->payment_method} to {$request->account_number}",
                'reference_id' => 'WD-' . $withdrawReq->id,
                'status' => 'pending',
            ]);

            Notification::create([
                'player_id' => $playerLocked->id,
                'user_id' => $playerLocked->id,
                'title' => 'Withdrawal Submitted',
                'message' => "Your withdrawal request of ৳{$amount} via {$request->payment_method} has been submitted for review.",
                'type' => 'withdraw',
            ]);

            DB::commit();

            TelegramService::sendWithdrawalNotification($withdrawReq);
            \App\Services\FirebaseService::sendWithdrawalPushToAdmins($withdrawReq);

            return redirect()->back()->with('success', 'Withdrawal request submitted successfully and is pending admin approval.');
        } catch (\Exception $e) {
            DB::rollBack();
            Log::error("Withdrawal error: " . $e->getMessage());
            return redirect()->back()->with('error', 'উইথড্র আবেদন প্রক্রিয়াকরণে সমস্যা হয়েছে। অনুগ্রহ করে আবার চেষ্টা করুন বা সাপোর্টে যোগাযোগ করুন।');
        }
    }
}
