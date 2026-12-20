<?php

namespace App\Http\Controllers;

use App\Models\DepositMethod;
use App\Models\DepositRequest;
use App\Models\Notification;
use App\Models\Player;
use App\Models\UserPaymentNumber;
use App\Services\TelegramService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class DepositController extends Controller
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

        $user = $player;
        $methods = DepositMethod::where('is_active', true)->orderBy('display_order', 'asc')->get();
        $deposits = DepositRequest::where('player_id', $player->id)->with('depositMethod')->latest()->paginate(10);
        $totalDeposited = (float) DepositRequest::where('player_id', $player->id)->where('status', 'approved')->sum('amount');
        $pendingDeposits = (float) DepositRequest::where('player_id', $player->id)->where('status', 'pending')->sum('amount');
        $depositBonusPercentage = (float) \App\Models\Setting::get('deposit_bonus_percentage', 3.0);
        $depositTimerMinutes = (int) \App\Models\Setting::get('deposit_timer_minutes', 5);
        $depositTimerSeconds = $depositTimerMinutes * 60;
        
        $categoriesSetting = \App\Models\Setting::get('deposit_categories', 'Agent, Personal, Payment');
        $depositCategories = array_values(array_filter(array_map('trim', explode(',', $categoriesSetting))));
        if (empty($depositCategories)) {
            $depositCategories = ['Agent', 'Personal', 'Payment'];
        }

        return view('deposit', compact('user', 'methods', 'deposits', 'totalDeposited', 'pendingDeposits', 'depositBonusPercentage', 'depositTimerMinutes', 'depositTimerSeconds', 'depositCategories'));
    }

    public function store(Request $request)
    {
        $player = $this->resolvePlayer();
        if (!$player) {
            return redirect()->route('home')->with('error', 'Please login to submit a deposit.');
        }

        // Automatic deposit mode active: manual deposit requests are not accepted
        if (\App\Services\MhPay\MhPayConfig::depositAutomaticActive()) {
            return redirect()->back()->with('error', 'ম্যানুয়াল পেমেন্ট বর্তমানে বন্ধ। অনুগ্রহ করে অটোমেটিক পেমেন্ট ব্যবহার করুন। (Manual payment is currently disabled.)');
        }

        $request->validate([
            'deposit_method_id' => 'required|exists:deposit_methods,id',
            'amount' => 'required|numeric|min:1',
            'sender_number' => 'nullable|string|max:50',
            'transaction_id' => 'required|string|max:100|unique:deposit_requests,transaction_id',
            'reference_number' => 'nullable|string|max:100',
            'payment_screenshot' => 'nullable|image|mimes:jpeg,png,jpg,webp|max:5120',
        ]);

        $method = DepositMethod::findOrFail($request->deposit_method_id);
        $senderNumber = $request->filled('sender_number') ? trim($request->sender_number) : ($player->phone ?? null);

        if ($request->filled('sender_number')) {
            $cleanSender = preg_replace('/\D/', '', $senderNumber);
            if (str_starts_with($cleanSender, '880')) {
                $cleanSender = substr($cleanSender, 2);
            }
            $isBank = (bool) (stripos($method->name, 'bank') !== false);
            if (!$isBank && !empty($cleanSender)) {
                if (strlen($cleanSender) < 8 || strlen($cleanSender) > 18) {
                    return redirect()->back()->withInput()->with('error', 'প্রেরক নম্বরটি (Sender Number) সঠিক নয়! সঠিক মোবাইল নম্বর প্রদান করুন।');
                }
            }
        }

        if ($request->amount < $method->min_amount || $request->amount > $method->max_amount) {
            return redirect()->back()->with('error', "Deposit amount must be between ৳{$method->min_amount} and ৳{$method->max_amount}.");
        }

        $chargeAmount = 0.00;
        if ($method->deposit_charge > 0) {
            $chargeAmount = round(($request->amount * $method->deposit_charge) / 100, 2);
        }
        $payableAmount = $request->amount + $chargeAmount;

        $screenshotPath = null;
        if ($request->hasFile('payment_screenshot')) {
            $file = $request->file('payment_screenshot');
            $filename = 'dep_' . time() . '_' . uniqid() . '.' . \App\Support\SafeUpload::imageExtension($file);
            $file->move(public_path('uploads/deposits'), $filename);
            $screenshotPath = 'uploads/deposits/' . $filename;
        }

        $depositTimerMinutes = (int) \App\Models\Setting::get('deposit_timer_minutes', 5);
        $expiresAt = now()->addMinutes(max(1, $depositTimerMinutes));

        $receiverNumber = $method->account_number ?? ($request->receiver_number ?? null);
        $source = DepositRequest::SOURCE_ADMIN;

        $deposit = DepositRequest::create([
            'player_id' => $player->id,
            'user_id' => $player->id,
            'deposit_method_id' => $method->id,
            'source' => $source,
            'amount' => $request->amount,
            'charge_amount' => $chargeAmount,
            'payable_amount' => $payableAmount,
            'sender_number' => $senderNumber,
            'receiver_number' => $receiverNumber,
            'transaction_id' => strtoupper(trim($request->transaction_id)),
            'reference_number' => $request->reference_number,
            'payment_screenshot' => $screenshotPath,
            'expires_at' => $expiresAt,
            'status' => 'pending',
        ]);

        try {
            UserPaymentNumber::bindNumber($senderNumber, $player->id, $player->username, $method->name);
        } catch (\Exception $e) {}

        Notification::create([
            'player_id' => $player->id,
            'user_id' => $player->id,
            'title' => 'Deposit Request Submitted',
            'message' => "Deposit request of ৳{$request->amount} via {$method->name} (TrxID: {$deposit->transaction_id}) received. Review in progress.",
            'type' => 'deposit',
        ]);

        TelegramService::sendDepositNotification($deposit);
        \App\Services\FirebaseService::sendDepositPushToAdmins($deposit);

        return redirect()->back()->with('success', 'Deposit request submitted successfully! Admin will verify your Transaction ID.');
    }

    public function expire($id)
    {
        $player = $this->resolvePlayer();
        $deposit = $player ? DepositRequest::where('player_id', $player->id)->where('id', $id)->first() : null;
        if ($deposit) {
            return response()->json([
                'success' => true,
                'message' => 'Deposit session timer completed. Request remains pending for Admin verification.',
                'status' => $deposit->status,
            ]);
        }
        return response()->json(['success' => false], 400);
    }
}
