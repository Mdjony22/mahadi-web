<?php

namespace App\Http\Controllers;

use App\Models\Player;
use App\Models\ReferralAccount;
use App\Models\ReferralCommission;
use App\Models\ReferralTransfer;
use App\Models\Setting;
use App\Services\ReferralCommissionService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Str;

class ReferralPortalController extends Controller
{
    protected ReferralCommissionService $referralService;

    public function __construct(ReferralCommissionService $referralService)
    {
        $this->referralService = $referralService;
    }

    /**
     * Landing / Entry route: redirect to dashboard if authenticated, else login.
     */
    public function index()
    {
        if (Auth::guard('referral')->check()) {
            return redirect()->route('referral.dashboard');
        }

        return redirect()->route('referral.login');
    }

    /**
     * Show Referral Login form.
     */
    public function showLogin()
    {
        if (Auth::guard('referral')->check()) {
            return redirect()->route('referral.dashboard');
        }

        return view('referral.login');
    }

    /**
     * Handle Referral Login.
     */
    public function login(Request $request)
    {
        $request->validate([
            'username' => 'required|string',
            'password' => 'required|string',
        ]);

        $throttleKey = Str::transliterate(Str::lower($request->input('username')) . '|' . $request->ip());

        if (RateLimiter::tooManyAttempts($throttleKey, 5)) {
            $seconds = RateLimiter::availableIn($throttleKey);
            return redirect()->back()
                ->withInput($request->except('password'))
                ->with('error', "অতিরিক্ত লগইন চেষ্টার কারণে একাউন্ট সাময়িকভাবে লক হয়েছে। {$seconds} সেকেন্ড পর চেষ্টা করুন।");
        }

        $remember = $request->boolean('remember');

        if (Auth::guard('referral')->attempt([
            'username' => strtolower(trim($request->username)),
            'password' => $request->password,
        ], $remember)) {
            RateLimiter::clear($throttleKey);

            $account = Auth::guard('referral')->user();

            if (!$account->isActive()) {
                Auth::guard('referral')->logout();
                return redirect()->back()
                    ->withInput($request->except('password'))
                    ->with('error', 'আপনার রেফারেল অ্যাকাউন্টটি সাময়িকভাবে স্থগিত করা হয়েছে। অ্যাডমিনের সাথে যোগাযোগ করুন।');
            }

            $account->update([
                'last_login_at' => now(),
                'last_login_ip' => $request->ip(),
            ]);

            $request->session()->regenerate();

            return redirect()->intended(route('referral.dashboard'))
                ->with('success', "স্বাগতম, {$account->username}! আপনার রেফারেল প্যানেল প্রস্তুত।");
        }

        RateLimiter::hit($throttleKey, 60);

        return redirect()->back()
            ->withInput($request->except('password'))
            ->with('error', 'ইউজারনেম অথবা পাসওয়ার্ড সঠিক নয়। দয়া করে আবার চেষ্টা করুন।');
    }

    /**
     * Show Referral Registration form.
     */
    public function showRegister()
    {
        if (Auth::guard('referral')->check()) {
            return redirect()->route('referral.dashboard');
        }

        if (!$this->referralService->isRegistrationEnabled()) {
            return redirect()->route('referral.login')
                ->with('error', 'নতুন রেফারেল রেজিস্ট্রেশন বর্তমানে সাময়িকভাবে বন্ধ রয়েছে।');
        }

        return view('referral.register');
    }

    /**
     * Handle Referral Registration.
     */
    public function register(Request $request)
    {
        if (!$this->referralService->isRegistrationEnabled()) {
            return redirect()->route('referral.login')
                ->with('error', 'নতুন রেফারেল রেজিস্ট্রেশন বর্তমানে সাময়িকভাবে বন্ধ রয়েছে।');
        }

        $request->validate([
            'username' => 'required|string|min:3|max:50|alpha_dash|unique:referral_accounts,username',
            'password' => 'required|string|min:6|confirmed',
            'phone'    => 'nullable|string|max:20',
            'email'    => 'nullable|email|max:255',
            'player_identifier' => 'nullable|string',
            'player_password'   => 'nullable|string',
        ], [
            'username.required'  => 'রেফারেল ইউজারনেম দিন।',
            'username.unique'    => 'এই ইউজারনেমটি ইতিমধ্যে ব্যবহৃত হয়েছে।',
            'password.required'  => 'পাসওয়ার্ড দিন।',
            'password.confirmed' => 'উভয় পাসওয়ার্ড একই হতে হবে।',
        ]);

        $linkedPlayer = null;

        if ($request->filled('player_identifier') && $request->filled('player_password')) {
            $ident = trim($request->player_identifier);
            $candidatePlayer = Player::where('username', $ident)
                ->orWhere('player_id', $ident)
                ->orWhere('phone', $ident)
                ->first();

            if ($candidatePlayer && Hash::check($request->player_password, $candidatePlayer->password)) {
                $linkedPlayer = $candidatePlayer;
            }
        }

        $referralCode = ReferralAccount::generateUniqueCode();

        $account = ReferralAccount::create([
            'player_id'         => $linkedPlayer ? $linkedPlayer->id : null,
            'username'          => strtolower(trim($request->username)),
            'password'          => Hash::make($request->password),
            'referral_code'     => $referralCode,
            'phone'             => $request->filled('phone') ? trim($request->phone) : null,
            'email'             => $request->filled('email') ? trim($request->email) : null,
            'balance'           => 0.00,
            'total_earned'      => 0.00,
            'total_transferred' => 0.00,
            'status'            => 'active',
            'last_login_at'     => now(),
            'last_login_ip'     => $request->ip(),
        ]);

        Auth::guard('referral')->login($account);
        $request->session()->regenerate();

        return redirect()->route('referral.dashboard')
            ->with('success', 'রেফারেল অ্যাকাউন্ট সফলভাবে তৈরি হয়েছে! আপনার রেফারেল কোড: ' . $referralCode);
    }

    /**
     * Referral Dashboard (Mobile-App-Like Interface).
     */
    public function dashboard()
    {
        /** @var ReferralAccount $account */
        $account = Auth::guard('referral')->user();

        // Calculate Overview Statistics
        $totalReferredPlayers = $account->referredPlayers()->count();
        $totalValidBets = $account->valid_referred_bets_count;
        $totalEarnings = (float) $account->total_earned;
        $availableBalance = (float) $account->balance;
        $todayEarnings = $account->today_earnings;
        $thisWeekEarnings = $account->this_week_earnings;
        $thisMonthEarnings = $account->this_month_earnings;
        $lastMonthEarnings = $account->last_month_earnings;

        $commissionRate = $this->referralService->getCommissionPercentage();
        $minTransfer = $this->referralService->getMinTransferLimit();
        $maxTransfer = $this->referralService->getMaxTransferLimit();

        // Recent Activity
        $recentCommissions = $account->commissions()
            ->with('player')
            ->latest()
            ->take(8)
            ->get();

        $recentTransfers = $account->transfers()
            ->with('player')
            ->latest()
            ->take(5)
            ->get();

        return view('referral.dashboard', compact(
            'account',
            'totalReferredPlayers',
            'totalValidBets',
            'totalEarnings',
            'availableBalance',
            'todayEarnings',
            'thisWeekEarnings',
            'thisMonthEarnings',
            'lastMonthEarnings',
            'commissionRate',
            'minTransfer',
            'maxTransfer',
            'recentCommissions',
            'recentTransfers'
        ));
    }

    /**
     * Paginated Earnings History Ledger.
     */
    public function earnings(Request $request)
    {
        /** @var ReferralAccount $account */
        $account = Auth::guard('referral')->user();

        $query = $account->commissions()->with('player')->latest();

        if ($request->filled('status') && $request->status !== 'all') {
            $query->where('status', $request->status);
        }

        if ($request->filled('search')) {
            $s = trim($request->search);
            $query->where(function ($q) use ($s) {
                $q->where('bet_id', 'like', "%{$s}%")
                  ->orWhere('game_name', 'like', "%{$s}%")
                  ->orWhereHas('player', function ($pq) use ($s) {
                      $pq->where('username', 'like', "%{$s}%")
                         ->orWhere('player_id', 'like', "%{$s}%");
                  });
            });
        }

        if ($request->filled('date_from')) {
            $query->whereDate('created_at', '>=', $request->date_from);
        }
        if ($request->filled('date_to')) {
            $query->whereDate('created_at', '<=', $request->date_to);
        }

        $commissions = $query->paginate(20)->withQueryString();

        return view('referral.earnings', compact('account', 'commissions'));
    }

    /**
     * Money Transfer Interface and History.
     */
    public function transfer()
    {
        /** @var ReferralAccount $account */
        $account = Auth::guard('referral')->user();

        $minTransfer = $this->referralService->getMinTransferLimit();
        $maxTransfer = $this->referralService->getMaxTransferLimit();

        $transfers = $account->transfers()
            ->with('player')
            ->latest()
            ->paginate(15);

        return view('referral.transfer', compact('account', 'minTransfer', 'maxTransfer', 'transfers'));
    }

    /**
     * Search recipient user by User ID, Username, or Phone Number.
     */
    public function searchUser(Request $request)
    {
        /** @var ReferralAccount $account */
        $account = Auth::guard('referral')->user();

        $query = trim((string)$request->input('query', $request->input('identifier', '')));
        if ($query === '') {
            return response()->json([
                'success' => false,
                'message' => 'ইউজার খোঁজার জন্য User ID, Username অথবা Phone Number লিখুন।',
            ], 422);
        }

        $player = $this->referralService->findRecipientPlayer($query);

        if (!$player) {
            return response()->json([
                'success' => false,
                'message' => 'প্রদত্ত তথ্য অনুযায়ী কোনো ইউজার খুঁজে পাওয়া যায়নি।',
            ], 404);
        }

        if (!$player->is_active || ($player->status && $player->status !== 'active')) {
            return response()->json([
                'success' => false,
                'message' => 'এই ইউজার অ্যাকাউন্টটি নিষ্ক্রিয় বা স্থগিত রয়েছে।',
            ], 422);
        }

        return response()->json([
            'success' => true,
            'message' => 'ইউজার শনাক্তকরণ সফল হয়েছে।',
            'data'    => $this->referralService->formatRecipientInfo($player),
        ]);
    }

    /**
     * Execute Money Transfer from Referral Account to Any Identified Player Account.
     */
    public function processTransfer(Request $request)
    {
        /** @var ReferralAccount $account */
        $account = Auth::guard('referral')->user();

        $minLimit = $this->referralService->getMinTransferLimit();
        $maxLimit = $this->referralService->getMaxTransferLimit();

        $request->validate([
            'recipient_identifier' => 'required|string',
            'amount'               => ['required', 'numeric', "min:{$minLimit}", "max:{$maxLimit}"],
        ], [
            'recipient_identifier.required' => 'প্রাপক ইউজারের তথ্য (User ID / Username / Phone) দিন।',
            'amount.required'              => 'স্থানান্তরের পরিমাণ লিখুন।',
            'amount.min'                   => "নূন্যতম স্থানান্তরের পরিমাণ ৳" . number_format($minLimit, 2),
            'amount.max'                   => "সর্বোচ্চ স্থানান্তরের পরিমাণ ৳" . number_format($maxLimit, 2),
        ]);

        $amount = (float) $request->amount;

        if ((float)$account->balance < $amount) {
            return redirect()->back()
                ->withInput()
                ->with('error', 'পর্যাপ্ত ব্যালেন্স না থাকলে ট্রান্সফার করা যাবে না। আপনার বর্তমান ব্যালেন্স ৳' . number_format($account->balance, 2));
        }

        $recipient = $this->referralService->findRecipientPlayer($request->recipient_identifier);

        if (!$recipient) {
            return redirect()->back()
                ->withInput()
                ->with('error', 'ইউজার খুঁজে পাওয়া যায়নি। অনুগ্রহ করে সঠিক তথ্য দিয়ে আবার চেষ্টা করুন।');
        }

        if (!$recipient->is_active || ($recipient->status && $recipient->status !== 'active')) {
            return redirect()->back()
                ->withInput()
                ->with('error', 'প্রাপক ইউজার অ্যাকাউন্টটি বর্তমানে সক্রিয় নয়।');
        }

        try {
            $transfer = $this->referralService->transferToPlayerAccount($account, $amount, $request->ip(), $recipient);

            return redirect()->route('referral.transfer')
                ->with('success', "৳ " . number_format($transfer->amount, 2) . " সফলভাবে ইউজার '{$recipient->username}' ({$recipient->player_id})-এর অ্যাকাউন্টে স্থানান্তর করা হয়েছে! (Ref: {$transfer->transfer_reference})");
        } catch (\Throwable $e) {
            return redirect()->back()
                ->withInput()
                ->with('error', 'স্থানান্তর ব্যর্থ হয়েছে: ' . \App\Support\SafeError::message($e));
        }
    }

    /**
     * Referred Players List.
     */
    public function players(Request $request)
    {
        /** @var ReferralAccount $account */
        $account = Auth::guard('referral')->user();

        $query = $account->referredPlayers()->latest();

        if ($request->filled('search')) {
            $s = trim($request->search);
            $query->where(function ($q) use ($s) {
                $q->where('username', 'like', "%{$s}%")
                  ->orWhere('player_id', 'like', "%{$s}%");
            });
        }

        $players = $query->paginate(20)->withQueryString();

        return view('referral.players', compact('account', 'players'));
    }

    /**
     * Link Player Account for unlinked referral users.
     */
    public function linkPlayer(Request $request)
    {
        /** @var ReferralAccount $account */
        $account = Auth::guard('referral')->user();

        if (!empty($account->player_id)) {
            return redirect()->back()->with('error', 'আপনার অ্যাকাউন্টে ইতিমধ্যে একটি গেমিং অ্যাকাউন্ট সংযুক্ত রয়েছে।');
        }

        $request->validate([
            'player_identifier' => 'required|string',
            'player_password'   => 'required|string',
        ]);

        $ident = trim($request->player_identifier);
        $player = Player::where('username', $ident)
            ->orWhere('player_id', $ident)
            ->orWhere('phone', $ident)
            ->first();

        if (!$player || !Hash::check($request->player_password, $player->password)) {
            return redirect()->back()->with('error', 'গেমিং অ্যাকাউন্টের ইউজারনেম অথবা পাসওয়ার্ড সঠিক নয়।');
        }

        if (ReferralAccount::where('player_id', $player->id)->where('id', '!=', $account->id)->exists()) {
            return redirect()->back()->with('error', 'উক্ত গেমিং অ্যাকাউন্টে ইতিমধ্যে অন্য একটি রেফারেল অ্যাকাউন্ট সংযুক্ত রয়েছে।');
        }

        $account->update(['player_id' => $player->id]);

        return redirect()->back()->with('success', 'গেমিং অ্যাকাউন্ট (' . $player->username . ') সফলভাবে সংযুক্ত হয়েছে!');
    }

    /**
     * Handle Referral Logout.
     */
    public function logout(Request $request)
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

        return redirect()->route('referral.login')
            ->with('success', 'আপনি সফলভাবে রেফারেল অ্যাকাউন্ট থেকে লগআউট হয়েছেন।');
    }

    /**
     * Referral Portal Custom App / APK Download
     */
    public function downloadApp()
    {
        $appUrl = Setting::get('referral_app_download_url');

        $localApkPaths = [
            public_path('downloads/referral-app.apk'),
            public_path('downloads/referral.apk'),
            public_path('referral-app.apk'),
            public_path('referral.apk'),
        ];

        foreach ($localApkPaths as $path) {
            if (file_exists($path)) {
                $apkSlug = \Illuminate\Support\Str::slug((string) (\App\Models\Setting::get('site_name') ?: config('app.name', 'app'))) ?: 'app';
        return response()->download($path, "{$apkSlug}-referral.apk", [
                    'Content-Type' => 'application/vnd.android.package-archive',
                ]);
            }
        }

        if (!empty($appUrl) && $appUrl !== '#' && filter_var($appUrl, FILTER_VALIDATE_URL)) {
            return redirect()->away($appUrl);
        }

        return redirect()->route('referral.dashboard')->with('info', 'রেফারেল পার্টনার অ্যাপ্লিকেশন ডাউনলোড লিংক প্রস্তুত হচ্ছে, অনুগ্রহ করে কিছুক্ষণ পর আবার চেষ্টা করুন।');
    }
}
