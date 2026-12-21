<?php

namespace App\Http\Controllers;

use App\Models\Player;
use App\Models\Transaction;
use App\Models\AdminAuditLog;
use App\Models\Setting;
use App\Models\Bonus;
use App\Models\UserBonus;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class AdminUserController extends Controller
{
    /**
     * Dedicated Player account list & management.
     */
    public function index(Request $request)
    {
        $query = Player::query();

        if ($request->filled('search')) {
            $search = trim($request->search);
            $query->where(function($q) use ($search) {
                $q->where('name', 'like', "%{$search}%")
                  ->orWhere('username', 'like', "%{$search}%")
                  ->orWhere('phone', 'like', "%{$search}%")
                  ->orWhere('email', 'like', "%{$search}%");
            });
        }

        if ($request->filled('kyc')) {
            $query->where('kyc_status', $request->kyc);
        }

        if ($request->filled('phone_verified')) {
            if ($request->phone_verified === 'verified') {
                $query->whereNotNull('phone_verified_at')
                      ->whereNotNull('phone_verified_number')
                      ->whereColumn('phone', '=', 'phone_verified_number');
            } elseif ($request->phone_verified === 'unverified') {
                $query->where(function($q) {
                    $q->whereNull('phone_verified_at')
                      ->orWhereNull('phone_verified_number')
                      ->orWhereColumn('phone', '!=', 'phone_verified_number');
                });
            }
        }

        if ($request->filled('status')) {
            $query->where('status', $request->status);
        }

        $users = $query->latest()->paginate(15);
        $roles = collect(); // Legacy role collection placeholder for view compatibility

        return view('admin.users', compact('users', 'roles'));
    }

    /**
     * Create a new Player account.
     */
    public function store(Request $request)
    {
        $request->validate([
            'name' => 'required|string|max:255',
            'username' => 'required|string|max:50|alpha_dash:ascii|not_regex:/^[0-9]+$/|unique:players,username',
            'phone' => 'required|string|max:20|unique:players,phone',
            'email' => 'nullable|email|unique:players,email',
            'password' => 'required|string|min:6',
        ]);

        $isPhoneVerified = $request->has('phone_verified') ? $request->boolean('phone_verified') : true;

        $player = Player::create([
            'name' => $request->name,
            'username' => $request->username,
            'phone' => $request->phone,
            'phone_verified_at' => $isPhoneVerified ? now() : null,
            'phone_verified_number' => $isPhoneVerified ? $request->phone : null,
            'email' => $request->email ?? ($request->username . '@' . (parse_url((string) config('app.url'), PHP_URL_HOST) ?: 'example.com')),
            'password' => Hash::make($request->password),
            'security_pin' => Hash::make('1234'),
            'referral_code' => 'LAK' . strtoupper(Str::random(6)),
            'status' => 'active',
            'is_active' => true,
            'kyc_status' => 'unverified',
            'balance' => 0.00,
            'bonus_balance' => 0.00,
            'currency' => 'BDT',
        ]);

        // Auto-credit registration bonus if enabled
        $explicitBonusChoice = $request->has('apply_welcome_bonus');
        $applyBonus = $explicitBonusChoice ? (bool) $request->apply_welcome_bonus : true;

        $rawBonusEnabled = Setting::get('register_bonus_enabled', '1');
        $regBonusEnabled = ($rawBonusEnabled === '1' || $rawBonusEnabled === 1 || $rawBonusEnabled === true || $rawBonusEnabled === 'true' || $rawBonusEnabled === 'on');

        if ($request->filled('custom_bonus_amount')) {
            $regBonusAmount = (float) $request->custom_bonus_amount;
            $regBonusEnabled = true;
        } else {
            $rawBonusAmount = Setting::get('register_bonus_amount', null);
            $regBonusAmount = ($rawBonusAmount !== null && $rawBonusAmount !== '') ? (float) $rawBonusAmount : 50.00;
        }

        if ($applyBonus && $regBonusEnabled && $regBonusAmount > 0) {
            $rawMultiplier = Setting::get('register_bonus_turnover_multiplier', '1.00');
            $turnoverMultiplier = is_numeric($rawMultiplier) ? (float) $rawMultiplier : 1.00;
            $requiredTurnover = $turnoverMultiplier > 0 ? round($regBonusAmount * $turnoverMultiplier, 2) : 0.00;

            $player->balance += $regBonusAmount;
            $player->bonus_balance += $regBonusAmount;
            $player->required_turnover = ((float)($player->required_turnover ?? 0)) + $requiredTurnover;
            $player->save();

            $signupBonus = Bonus::firstOrCreate(
                ['type' => 'signup'],
                [
                    'name' => 'Sign Up Welcome Bonus',
                    'amount' => $regBonusAmount,
                    'min_deposit' => 0.00,
                    'is_active' => true,
                ]
            );

            UserBonus::create([
                'user_id' => $player->id,
                'bonus_id' => $signupBonus ? $signupBonus->id : null,
                'amount' => $regBonusAmount,
                'status' => 'claimed',
            ]);

            Transaction::create([
                'user_id' => $player->id,
                'type' => 'bonus',
                'amount' => $regBonusAmount,
                'balance_after' => $player->balance,
                'description' => "Welcome Registration Bonus credited (৳" . number_format($regBonusAmount, 2) . ")",
                'reference_id' => 'REG-BONUS-' . strtoupper(uniqid()),
                'status' => 'completed',
            ]);
        }

        AdminAuditLog::create([
            'admin_id' => Auth::guard('admin')->id() ?? Auth::id(),
            'action' => 'CREATE_PLAYER',
            'ip_address' => $request->ip(),
            'details' => json_encode(['player_id' => $player->id, 'username' => $player->username]),
        ]);

        return redirect()->back()->with('success', 'Player created successfully!');
    }

    /**
     * Update existing Player details.
     */
    public function update(Request $request, $id)
    {
        $player = Player::findOrFail($id);

        $request->validate([
            'name' => 'required|string|max:255',
            'phone' => ['required', 'string', 'max:20', 'unique:players,phone,' . $player->id],
            'email' => ['nullable', 'email', 'unique:players,email,' . $player->id],
            'referral_code' => ['nullable', 'string', 'max:50', 'alpha_num', 'unique:players,referral_code,' . $player->id],
            'status' => 'required|in:active,suspended,banned',
            'kyc_status' => 'required|in:unverified,verified,pending',
            'password' => 'nullable|string|min:6',
            'security_pin' => 'nullable|string|min:4|max:4',
        ]);

        if ($request->filled('referral_code')) {
            $customRef = strtoupper(trim($request->referral_code));
            $ownRefAccId = $player->ownReferralAccount ? $player->ownReferralAccount->id : null;
            $dupInAccounts = \App\Models\ReferralAccount::where('referral_code', $customRef)
                ->when($ownRefAccId, function ($q) use ($ownRefAccId) {
                    $q->where('id', '!=', $ownRefAccId);
                })->exists();

            if ($dupInAccounts) {
                return redirect()->back()
                    ->withErrors(['referral_code' => 'এই রেফারেল কোডটি ইতিমধ্যে একটি রেফারেল অ্যাকাউন্টে ব্যবহৃত হচ্ছে।'])
                    ->withInput();
            }

            $player->referral_code = $customRef;
            if ($player->ownReferralAccount) {
                $player->ownReferralAccount->update(['referral_code' => $customRef]);
            }
        }

        $player->name = $request->name;
        $player->phone = $request->phone;
        if ($request->filled('email')) {
            $player->email = $request->email;
        }
        $player->status = $request->status;
        $player->is_active = ($request->status === 'active');
        $player->kyc_status = $request->kyc_status;
        $player->allow_play_without_deposit = $request->boolean('allow_play_without_deposit');
        $player->skip_turnover = $request->boolean('skip_turnover');
        $player->non_withdrawable_balance = $player->getNonWithdrawableBalance();

        if ($request->has('phone_verified')) {
            if ($request->phone_verified === 'verified' || $request->phone_verified === '1' || $request->boolean('phone_verified')) {
                $player->phone_verified_at = $player->phone_verified_at ?? now();
                $player->phone_verified_number = $player->phone;
            } else {
                $player->phone_verified_at = null;
                $player->phone_verified_number = null;
            }
        } elseif ($player->isPhoneVerified() && $player->phone !== $request->phone) {
            $player->phone_verified_number = $player->phone;
        }

        if ($request->filled('password')) {
            $player->password = Hash::make($request->password);
        }

        if ($request->filled('security_pin')) {
            $player->security_pin = Hash::make($request->security_pin);
        }

        $player->save();

        // Keep matching User record in sync
        $user = \App\Models\User::where('username', $player->username)->first();
        if ($user) {
            $user->name = $player->name;
            $user->phone = $player->phone;
            if ($request->filled('email')) {
                $user->email = $player->email;
            }
            $user->phone_verified_at = $player->phone_verified_at;
            $user->phone_verified_number = $player->phone_verified_number;
            $user->save();
        }

        AdminAuditLog::create([
            'admin_id' => Auth::guard('admin')->id() ?? Auth::id(),
            'action' => 'UPDATE_PLAYER',
            'ip_address' => $request->ip(),
            'details' => json_encode(['player_id' => $player->id, 'username' => $player->username]),
        ]);

        return redirect()->back()->with('success', "Player account for @{$player->username} updated successfully!");
    }

    /**
     * Adjust Player balance directly in dedicated players table.
     */
    public function adjustBalance(Request $request, $id)
    {
        $player = Player::findOrFail($id);

        $request->validate([
            'type' => 'required|in:add,subtract',
            'wallet_type' => 'required|in:main,bonus,referral',
            'amount' => 'required|numeric|min:0.01',
            'reason' => 'required|string|max:255',
        ]);

        $amount = (float) $request->amount;

        try {
            DB::transaction(function () use ($player, $request, $amount) {
                // Ensure atomic concurrency row lock
                $lockedPlayer = Player::where('id', $player->id)->lockForUpdate()->firstOrFail();

                if ($request->type === 'add') {
                    if ($request->wallet_type === 'bonus') {
                        $lockedPlayer->bonus_balance = (float)$lockedPlayer->bonus_balance + $amount;
                    } elseif ($request->wallet_type === 'referral') {
                        $lockedPlayer->referral_balance = (float)$lockedPlayer->referral_balance + $amount;
                    } else {
                        $lockedPlayer->balance = round((float)$lockedPlayer->balance + $amount, 2);
                        $lockedPlayer->addNonWithdrawableFunds($amount);
                    }
                } else {
                    if ($request->wallet_type === 'bonus') {
                        if ($lockedPlayer->bonus_balance < $amount) {
                            throw new \Exception("Insufficient bonus balance to subtract ৳{$amount}.");
                        }
                        $lockedPlayer->bonus_balance = (float)$lockedPlayer->bonus_balance - $amount;
                    } elseif ($request->wallet_type === 'referral') {
                        if ($lockedPlayer->referral_balance < $amount) {
                            throw new \Exception("Insufficient referral balance to subtract ৳{$amount}.");
                        }
                        $lockedPlayer->referral_balance = (float)$lockedPlayer->referral_balance - $amount;
                    } else {
                        if ($lockedPlayer->balance < $amount) {
                            throw new \Exception("Insufficient main balance to subtract ৳{$amount}.");
                        }
                        $lockedPlayer->balance = round((float)$lockedPlayer->balance - $amount, 2);
                        if ((float)($lockedPlayer->bet_win_balance ?? 0.00) > (float)$lockedPlayer->balance) {
                            $lockedPlayer->bet_win_balance = (float)$lockedPlayer->balance;
                        }
                        $lockedPlayer->non_withdrawable_balance = $lockedPlayer->getNonWithdrawableBalance();
                        $lockedPlayer->required_turnover = $lockedPlayer->non_withdrawable_balance;
                    }
                }
                $lockedPlayer->save();

                // Record Transaction
                Transaction::create([
                    'user_id' => $lockedPlayer->id,
                    'player_id' => $lockedPlayer->id,
                    'type' => $request->type === 'add' ? 'admin_credit' : 'admin_debit',
                    'amount' => $amount,
                    'balance_after' => $lockedPlayer->balance,
                    'description' => "Admin balance adjustment ({$request->type}): {$request->reason}",
                    'reference_id' => 'ADJ-' . strtoupper(Str::random(8)),
                    'status' => 'completed',
                ]);
            });

            AdminAuditLog::create([
                'admin_id' => Auth::guard('admin')->id() ?? Auth::id(),
                'action' => 'ADJUST_BALANCE',
                'ip_address' => $request->ip(),
                'details' => json_encode([
                    'player_id' => $player->id,
                    'type' => $request->type,
                    'wallet_type' => $request->wallet_type,
                    'amount' => $amount,
                    'reason' => $request->reason,
                ]),
            ]);

            return redirect()->back()->with('success', "Balance for @{$player->username} updated successfully!");
        } catch (\Exception $e) {
            return redirect()->back()->with('error', \App\Support\SafeError::message($e));
        }
    }

    /**
     * Toggle Player KYC verification status.
     */
    public function toggleKyc($id)
    {
        $player = Player::findOrFail($id);
        $player->kyc_status = ($player->kyc_status === 'verified') ? 'unverified' : 'verified';
        $player->save();

        return redirect()->back()->with('success', 'KYC status updated for player!');
    }

    /**
     * Toggle Player Phone / Number verification status.
     */
    public function togglePhoneVerify(Request $request, $id)
    {
        $player = Player::findOrFail($id);
        $adminId = Auth::guard('admin')->id() ?? Auth::id();

        if ($player->isPhoneVerified()) {
            $player->phone_verified_at = null;
            $player->phone_verified_number = null;
            $msg = "নম্বর ভেরিফিকেশন বাতিল করা হয়েছে (Unverified) - @{$player->username}";
            $newStatus = 'unverified';
        } else {
            $player->phone_verified_at = now();
            $player->phone_verified_number = $player->phone;
            $msg = "নম্বর সফলভাবে ভেরিফাইড করা হয়েছে (Verified) - @{$player->username} ({$player->phone})";
            $newStatus = 'verified';
        }
        $player->save();

        // Keep matching User record in sync
        $user = \App\Models\User::where('username', $player->username)
            ->orWhere('phone', $player->phone)
            ->first();
        if ($user) {
            $user->phone_verified_at = $player->phone_verified_at;
            $user->phone_verified_number = $player->phone_verified_number;
            $user->save();
        }

        AdminAuditLog::create([
            'admin_id' => $adminId,
            'action' => 'TOGGLE_PLAYER_PHONE_VERIFY',
            'ip_address' => $request->ip(),
            'details' => json_encode([
                'player_id' => $player->id,
                'username' => $player->username,
                'phone' => $player->phone,
                'phone_verified_status' => $newStatus,
            ]),
        ]);

        return redirect()->back()->with('success', $msg);
    }

    /**
     * Toggle Player ban status.
     */
    public function toggleBan(Request $request, $id)
    {
        $player = Player::findOrFail($id);

        if ($player->status === 'banned') {
            $player->status = 'active';
            $player->is_active = true;
            $msg = 'Player unbanned successfully!';
        } else {
            $player->status = 'banned';
            $player->is_active = false;
            $msg = 'Player banned successfully!';
        }
        $player->save();

        AdminAuditLog::create([
            'admin_id' => Auth::guard('admin')->id() ?? Auth::id(),
            'action' => 'TOGGLE_PLAYER_BAN',
            'ip_address' => $request->ip(),
            'details' => json_encode(['player_id' => $player->id, 'status' => $player->status]),
        ]);

        return redirect()->back()->with('success', $msg);
    }

    /**
     * Delete Player account.
     */
    public function destroy($id)
    {
        $player = Player::findOrFail($id);
        $adminId = Auth::guard('admin')->id() ?? Auth::id();
        $username = $player->username;

        $player->delete();

        AdminAuditLog::create([
            'admin_id' => $adminId,
            'action' => 'DELETE_PLAYER',
            'ip_address' => request()->ip(),
            'details' => json_encode(['player_id' => $id, 'username' => $username]),
        ]);

        return redirect()->back()->with('success', "Player @{$username} has been deleted successfully!");
    }

    /**
     * Admin LoginAs (Impersonate Player).
     */
    public function loginAs($id)
    {
        $player = Player::findOrFail($id);
        $adminId = Auth::guard('admin')->id() ?? Auth::id();

        Auth::guard('player')->login($player);
        session(['impersonating' => true]);

        AdminAuditLog::create([
            'admin_id' => $adminId,
            'action' => 'LOGIN_AS_PLAYER',
            'ip_address' => request()->ip(),
            'details' => json_encode(['player_id' => $player->id, 'username' => $player->username]),
        ]);

        return redirect()->route('profile.index')->with('success', "এডমিন হিসেবে Player @{$player->username} একাউন্টে সফলভাবে প্রবেশ করেছেন!");
    }
}
