<?php

namespace App\Http\Controllers;

use App\Models\Agent;
use App\Models\AgentProfile;
use App\Models\AgentPaymentMethod;
use App\Models\AgentDeposit;
use App\Models\AgentTransaction;
use App\Models\AdminAuditLog;
use App\Models\ActivityLog;
use App\Services\IdentitySecurityService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Str;

class AdminAgentController extends Controller
{
    public function index(Request $request)
    {
        $query = Agent::query();

        if ($request->filled('search')) {
            $search = trim($request->search);
            $query->where(function($q) use ($search) {
                $q->where('name', 'like', "%{$search}%")
                  ->orWhere('code', 'like', "%{$search}%")
                  ->orWhere('username', 'like', "%{$search}%")
                  ->orWhere('phone', 'like', "%{$search}%")
                  ->orWhere('email', 'like', "%{$search}%");
            });
        }

        if ($request->filled('status')) {
            $query->where('status', $request->status);
        }

        $agents = $query->latest()->paginate(15);

        $totalAgents = Agent::count();
        $activeAgents = Agent::where('is_active', true)->count();
        $totalAgentBalance = (float) Agent::sum('balance');
        $totalCommissionBalance = (float) Agent::sum('commission_balance');

        return view('admin.agents', compact('agents', 'totalAgents', 'activeAgents', 'totalAgentBalance', 'totalCommissionBalance'));
    }

    /**
     * Create New Agent Account.
     */
    public function store(Request $request)
    {
        $request->validate([
            'name' => 'required|string|max:255',
            'username' => 'required|string|max:50|alpha_dash:ascii|not_regex:/^[0-9]+$/|unique:agents,username',
            'phone' => 'required|string|max:20|unique:agents,phone',
            'email' => 'nullable|email|unique:agents,email',
            'password' => 'required|string|min:6',
            'code' => 'nullable|string|max:20|unique:agents,code',
            'commission_rate' => 'nullable|numeric|min:0|max:100',
            'withdraw_commission_rate' => 'nullable|numeric|min:0|max:100',
            'initial_balance' => 'nullable|numeric|min:0',
        ]);

        if (IdentitySecurityService::isAgentPhoneTaken($request->phone)) {
            return redirect()->back()->withInput()->with('error', 'এই মোবাইল নম্বর দিয়ে ইতিমধ্যে একটি Agent একাউন্ট নিবন্ধিত রয়েছে।');
        }

        if ($request->filled('email') && IdentitySecurityService::isAgentEmailTaken($request->email)) {
            return redirect()->back()->withInput()->with('error', 'এই ইমেইল এড্রেস দিয়ে ইতিমধ্যে একটি Agent একাউন্ট নিবন্ধিত রয়েছে।');
        }

        DB::transaction(function () use ($request, &$agent) {
            $code = $request->code ? strtoupper(trim($request->code)) : ('AGT' . rand(1000, 9999));
            while (Agent::where('code', $code)->exists() || AgentProfile::where('agent_code', $code)->exists()) {
                $code = 'AGT' . rand(10000, 99999);
            }
            $initialBal = (float)($request->initial_balance ?? 0);

            $agent = Agent::create([
                'name' => $request->name,
                'username' => $request->username,
                'phone' => $request->phone,
                'email' => $request->email ?? ($request->username . '@' . (parse_url((string) config('app.url'), PHP_URL_HOST) ?: 'example.com')),
                'password' => Hash::make($request->password),
                'code' => $code,
                'balance' => $initialBal,
                'commission_balance' => 0.00,
                'commission_rate' => $request->commission_rate ?? 5.00,
                'withdraw_commission_rate' => $request->withdraw_commission_rate ?? null,
                'is_active' => true,
                'status' => 'active',
            ]);

            // Connect AgentProfile directly via agent_id
            AgentProfile::firstOrCreate(
                ['agent_id' => $agent->id],
                [
                    'agent_code' => $agent->code,
                    'credit_limit' => 200000.00,
                    'used_limit' => 0.00,
                    'commission_rate' => $agent->commission_rate,
                    'withdraw_commission_rate' => $agent->withdraw_commission_rate,
                    'commission_balance' => 0.00,
                ]
            );
        });

        $adminId = Auth::guard('admin')->id() ?? Auth::id();
        AdminAuditLog::create([
            'admin_id' => $adminId,
            'action' => 'CREATE_AGENT',
            'ip_address' => $request->ip(),
            'details' => json_encode(['agent_id' => $agent->id, 'code' => $agent->code, 'username' => $agent->username]),
        ]);

        return redirect()->back()->with('success', "Agent account {$agent->name} ({$agent->code}) created successfully!");
    }

    /**
     * Update Agent details, commission rates, and status.
     */
    public function update(Request $request, $id)
    {
        $agent = Agent::findOrFail($id);

        if (!$request->filled('code')) {
            $request->merge(['code' => $agent->code ?: ('AGT' . $agent->id)]);
        }

        $request->validate([
            'name' => 'required|string|max:255',
            'phone' => ['required', 'string', 'max:20', 'unique:agents,phone,' . $agent->id],
            'email' => ['nullable', 'email', 'unique:agents,email,' . $agent->id],
            'code' => ['nullable', 'string', 'max:20', 'unique:agents,code,' . $agent->id],
            'status' => 'required|in:active,inactive,suspended',
            'commission_rate' => 'nullable|numeric|min:0|max:100',
            'withdraw_commission_rate' => 'nullable|numeric|min:0|max:100',
            'password' => 'nullable|string|min:6',
        ]);

        if (IdentitySecurityService::isAgentPhoneTaken($request->phone, $agent->id)) {
            return redirect()->back()->withInput()->with('error', 'এই মোবাইল নম্বর দিয়ে ইতিমধ্যে একটি Agent একাউন্ট নিবন্ধিত রয়েছে।');
        }

        if ($request->filled('email') && IdentitySecurityService::isAgentEmailTaken($request->email, $agent->id)) {
            return redirect()->back()->withInput()->with('error', 'এই ইমেইল এড্রেস দিয়ে ইতিমধ্যে একটি Agent একাউন্ট নিবন্ধিত রয়েছে।');
        }

        try {
            DB::transaction(function () use ($request, $agent) {
                $agent->name = $request->name;
                $agent->phone = $request->phone;
                if ($request->filled('email')) {
                    $agent->email = $request->email;
                }
                $agent->code = strtoupper(trim($request->code));
                $agent->status = $request->status;
                $agent->is_active = ($request->status === 'active');
                $agent->commission_rate = $request->filled('commission_rate') ? (float)$request->commission_rate : 5.00;
                $agent->withdraw_commission_rate = $request->filled('withdraw_commission_rate') ? (float)$request->withdraw_commission_rate : null;

                if ($request->filled('password')) {
                    $agent->password = Hash::make($request->password);
                }

                $agent->save();

                // Update AgentProfile directly via agent_id
                $profile = AgentProfile::where('agent_id', $agent->id)->first();
                if ($profile) {
                    $profile->agent_code = $agent->code;
                    $profile->commission_rate = $agent->commission_rate;
                    $profile->withdraw_commission_rate = $agent->withdraw_commission_rate;
                    $profile->save();
                } else {
                    AgentProfile::create([
                        'agent_id' => $agent->id,
                        'agent_code' => $agent->code,
                        'credit_limit' => 200000.00,
                        'used_limit' => 0.00,
                        'commission_rate' => $agent->commission_rate,
                        'withdraw_commission_rate' => $agent->withdraw_commission_rate,
                        'commission_balance' => 0.00,
                    ]);
                }
            });
        } catch (\Exception $e) {
            return redirect()->back()->withInput()->with('error', 'Agent প্রোফাইল আপডেট ব্যর্থ হয়েছে: ' . \App\Support\SafeError::message($e));
        }

        AdminAuditLog::create([
            'admin_id' => Auth::id(),
            'action' => 'UPDATE_AGENT',
            'ip_address' => $request->ip(),
            'details' => json_encode(['agent_id' => $agent->id, 'code' => $agent->code]),
        ]);

        return redirect()->back()->with('success', "Agent {$agent->name} ({$agent->code}) updated successfully!");
    }

    /**
     * Adjust Agent Balance (Credit / Debit Main Balance).
     */
    public function adjustBalance(Request $request, $id)
    {
        $agent = Agent::findOrFail($id);

        $request->validate([
            'type' => 'required|in:add,subtract',
            'amount' => 'required|numeric|min:0.01',
            'reason' => 'required|string|max:255',
        ]);

        $amount = (float)$request->amount;

        try {
            DB::transaction(function () use (&$agent, $request, $amount) {
                $agent = Agent::whereKey($agent->id)->lockForUpdate()->firstOrFail();
                if ($request->type === 'add') {
                    $agent->balance += $amount;
                } else {
                    if ($agent->balance < $amount) {
                        throw new \Exception("Insufficient agent balance to subtract ৳{$amount}. Current balance: ৳{$agent->balance}");
                    }
                    $agent->balance -= $amount;
                }
                $agent->save();

                // Log Agent Transaction directly
                AgentTransaction::create([
                    'agent_id' => $agent->id,
                    'type' => $request->type === 'add' ? 'deposit' : 'withdraw',
                    'amount' => $amount,
                    'fine' => 0.00,
                    'commission' => 0.00,
                    'target_user_identifier' => 'Admin Balance Adjustment (' . $request->reason . ')',
                ]);
            });

            $adminId = Auth::guard('admin')->id() ?? Auth::id();
            AdminAuditLog::create([
                'admin_id' => $adminId,
                'action' => 'ADJUST_AGENT_BALANCE',
                'ip_address' => $request->ip(),
                'details' => json_encode([
                    'agent_id' => $agent->id,
                    'type' => $request->type,
                    'amount' => $amount,
                    'reason' => $request->reason,
                ]),
            ]);

            return redirect()->back()->with('success', "Agent balance for {$agent->name} ({$agent->code}) updated to ৳" . number_format($agent->fresh()->balance, 2));
        } catch (\Exception $e) {
            return redirect()->back()->with('error', \App\Support\SafeError::message($e));
        }
    }

    /**
     * Toggle Agent active / inactive status.
     */
    public function toggleStatus($id)
    {
        $agent = Agent::findOrFail($id);
        $agent->is_active = !$agent->is_active;
        $agent->status = $agent->is_active ? 'active' : 'inactive';
        $agent->save();

        $adminId = Auth::guard('admin')->id() ?? Auth::id();
        AdminAuditLog::create([
            'admin_id' => $adminId,
            'action' => 'TOGGLE_AGENT_STATUS',
            'ip_address' => request()->ip(),
            'details' => json_encode(['agent_id' => $agent->id, 'is_active' => $agent->is_active]),
        ]);

        return redirect()->back()->with('success', "Agent status updated to " . ($agent->is_active ? 'Active' : 'Inactive'));
    }

    /**
     * Toggle Agent player panel visibility (Show / Hide in Player Panel List).
     */
    public function toggleVisibility($id)
    {
        $agent = Agent::findOrFail($id);
        $agent->is_visible_to_players = !$agent->is_visible_to_players;
        $agent->save();

        $adminId = Auth::guard('admin')->id() ?? Auth::id();
        AdminAuditLog::create([
            'admin_id' => $adminId,
            'action' => 'TOGGLE_AGENT_VISIBILITY',
            'ip_address' => request()->ip(),
            'details' => json_encode(['agent_id' => $agent->id, 'is_visible_to_players' => $agent->is_visible_to_players]),
        ]);

        return redirect()->back()->with('success', "Agent {$agent->name} visibility in player panel updated to " . ($agent->is_visible_to_players ? 'Visible (শো)' : 'Hidden (হাইড)'));
    }

    /**
     * =========================================================
     * AGENT PAYMENT / DEPOSIT MANAGEMENT (Section 13)
     * =========================================================
     */

    public function deposits(Request $request)
    {
        $query = AgentDeposit::with(['agent', 'paymentMethod'])->latest();

        if ($request->filled('status') && $request->status !== 'all') {
            $query->where('status', $request->status);
        }

        if ($request->filled('search')) {
            $search = trim($request->search);
            $query->where(function($q) use ($search) {
                $q->where('deposit_number', 'like', "%{$search}%")
                  ->orWhere('transaction_id', 'like', "%{$search}%")
                  ->orWhere('sender_number', 'like', "%{$search}%")
                  ->orWhereHas('agent', function($aq) use ($search) {
                      $aq->where('name', 'like', "%{$search}%")
                        ->orWhere('username', 'like', "%{$search}%")
                        ->orWhere('code', 'like', "%{$search}%")
                        ->orWhere('phone', 'like', "%{$search}%");
                  })
                  ->orWhereHas('agentProfile', function($pq) use ($search) {
                      $pq->where('agent_code', 'like', "%{$search}%")
                        ->orWhereHas('agent', function($aq) use ($search) {
                            $aq->where('name', 'like', "%{$search}%")
                              ->orWhere('username', 'like', "%{$search}%")
                              ->orWhere('code', 'like', "%{$search}%");
                        });
                  });
            });
        }

        $deposits = $query->paginate(20);

        $stats = [
            'total' => AgentDeposit::count(),
            'pending' => AgentDeposit::where('status', 'pending')->count(),
            'approved' => AgentDeposit::where('status', 'approved')->count(),
            'rejected' => AgentDeposit::where('status', 'rejected')->count(),
            'total_approved_amount' => (float) AgentDeposit::where('status', 'approved')->sum('amount'),
        ];

        return view('admin.agent_deposits', compact('deposits', 'stats'));
    }

    /**
     * Approve Agent Deposit Request (Adds amount to Agent Main Balance)
     */
    public function approveDeposit(Request $request, $id)
    {
        $deposit = AgentDeposit::with('agent')->findOrFail($id);

        if ($deposit->status !== 'pending') {
            return redirect()->back()->with('error', 'Only pending deposit requests can be approved.');
        }

        try {
            DB::transaction(function () use ($deposit) {
                $lockedDeposit = AgentDeposit::where('id', $deposit->id)->lockForUpdate()->firstOrFail();
                if ($lockedDeposit->status !== 'pending') {
                    throw new \Exception('Deposit is already ' . $lockedDeposit->status);
                }

                $agent = Agent::where('id', $lockedDeposit->agent_id)->lockForUpdate()->firstOrFail();

                // Add to Agent Main Balance
                $agent->balance += $lockedDeposit->amount;
                $agent->save();

                // Log Agent Transaction directly
                AgentTransaction::create([
                    'agent_id' => $agent->id,
                    'type' => 'deposit',
                    'amount' => $lockedDeposit->amount,
                    'fine' => 0.00,
                    'commission' => 0.00,
                    'target_user_identifier' => 'Agent Deposit (' . $lockedDeposit->deposit_number . ') via ' . $lockedDeposit->payment_method_name,
                ]);

                $lockedDeposit->status = 'approved';
                $lockedDeposit->processed_at = now();
                $lockedDeposit->processed_by_admin_id = Auth::id();
                $lockedDeposit->save();

                ActivityLog::log(
                    'Deposit Approved',
                    "Admin approved Agent Deposit Request #{$lockedDeposit->deposit_number} for ৳" . number_format($lockedDeposit->amount, 2) . " to Agent {$agent->username} ({$agent->code}). New Main Balance: ৳" . number_format($agent->balance, 2),
                    'admin',
                    Auth::id(),
                    Auth::user()->name ?? 'Admin'
                );
            });

            AdminAuditLog::create([
                'admin_id' => Auth::id(),
                'action' => 'APPROVE_AGENT_DEPOSIT',
                'ip_address' => $request->ip(),
                'details' => json_encode(['deposit_id' => $deposit->id, 'amount' => $deposit->amount, 'agent_id' => $deposit->agent_id]),
            ]);

            return redirect()->back()->with('success', "Agent Deposit Request #{$deposit->deposit_number} approved successfully! ৳" . number_format($deposit->amount, 2) . " credited to Agent Main Balance.");
        } catch (\Exception $e) {
            return redirect()->back()->with('error', 'Approval failed: ' . \App\Support\SafeError::message($e));
        }
    }

    /**
     * Reject Agent Deposit Request (No balance added)
     */
    public function rejectDeposit(Request $request, $id)
    {
        $deposit = AgentDeposit::findOrFail($id);

        if ($deposit->status !== 'pending') {
            return redirect()->back()->with('error', 'Only pending deposit requests can be rejected.');
        }

        $request->validate([
            'admin_note' => 'nullable|string|max:500',
        ]);

        try {
            DB::transaction(function () use ($deposit, $request) {
                $lockedDeposit = AgentDeposit::where('id', $deposit->id)->lockForUpdate()->firstOrFail();
                if ($lockedDeposit->status !== 'pending') {
                    throw new \Exception('Deposit is already ' . $lockedDeposit->status);
                }

                $lockedDeposit->status = 'rejected';
                $lockedDeposit->admin_note = $request->admin_note ?? 'Rejected by Admin';
                $lockedDeposit->processed_at = now();
                $lockedDeposit->processed_by_admin_id = Auth::id();
                $lockedDeposit->save();

                ActivityLog::log(
                    'Deposit Rejected',
                    "Admin rejected Agent Deposit Request #{$lockedDeposit->deposit_number}. Reason: {$lockedDeposit->admin_note}",
                    'admin',
                    Auth::id(),
                    Auth::user()->name ?? 'Admin'
                );
            });

            AdminAuditLog::create([
                'admin_id' => Auth::id(),
                'action' => 'REJECT_AGENT_DEPOSIT',
                'ip_address' => $request->ip(),
                'details' => json_encode(['deposit_id' => $deposit->id, 'reason' => $request->admin_note]),
            ]);

            return redirect()->back()->with('success', "Agent Deposit Request #{$deposit->deposit_number} rejected.");
        } catch (\Exception $e) {
            return redirect()->back()->with('error', 'Rejection failed: ' . \App\Support\SafeError::message($e));
        }
    }

    /**
     * =========================================================
     * AGENT PAYMENT METHOD MANAGEMENT (Section 14)
     * =========================================================
     */

    public function paymentMethods()
    {
        $methods = AgentPaymentMethod::orderBy('sort_order')->latest()->get();
        return view('admin.agent_payment_methods', compact('methods'));
    }

    public function storePaymentMethod(Request $request)
    {
        $request->validate([
            'name' => 'required|string|max:255',
            'type' => 'required|string|max:100',
            'account_number' => 'required|string|max:255',
            'account_name' => 'nullable|string|max:255',
            'min_amount' => 'nullable|numeric|min:0',
            'max_amount' => 'nullable|numeric|min:0',
            'deposit_charge' => 'nullable|numeric|min:0|max:100',
            'badge' => 'nullable|string|max:50',
            'color_theme' => 'nullable|string|max:50',
            'instructions_bn' => 'nullable|string',
            'instructions_en' => 'nullable|string',
            'sort_order' => 'nullable|integer',
        ]);

        $method = AgentPaymentMethod::create([
            'name' => $request->name,
            'type' => $request->type,
            'account_number' => $request->account_number,
            'account_name' => $request->account_name,
            'min_amount' => $request->min_amount ?? 100.00,
            'max_amount' => $request->max_amount ?? 500000.00,
            'deposit_charge' => $request->deposit_charge ?? 0.00,
            'badge' => $request->badge ?? 'Instant',
            'color_theme' => $request->color_theme ?? 'blue',
            'instructions_bn' => $request->instructions_bn,
            'instructions_en' => $request->instructions_en,
            'sort_order' => $request->sort_order ?? 0,
            'is_active' => true,
        ]);

        return redirect()->back()->with('success', "Agent Payment Method '{$method->name}' created successfully!");
    }

    public function updatePaymentMethod(Request $request, $id)
    {
        $method = AgentPaymentMethod::findOrFail($id);

        $request->validate([
            'name' => 'required|string|max:255',
            'type' => 'required|string|max:100',
            'account_number' => 'required|string|max:255',
            'account_name' => 'nullable|string|max:255',
            'min_amount' => 'nullable|numeric|min:0',
            'max_amount' => 'nullable|numeric|min:0',
            'deposit_charge' => 'nullable|numeric|min:0|max:100',
            'badge' => 'nullable|string|max:50',
            'color_theme' => 'nullable|string|max:50',
            'instructions_bn' => 'nullable|string',
            'instructions_en' => 'nullable|string',
            'sort_order' => 'nullable|integer',
        ]);

        $method->update([
            'name' => $request->name,
            'type' => $request->type,
            'account_number' => $request->account_number,
            'account_name' => $request->account_name,
            'min_amount' => $request->min_amount ?? 100.00,
            'max_amount' => $request->max_amount ?? 500000.00,
            'deposit_charge' => $request->deposit_charge ?? 0.00,
            'badge' => $request->badge ?? 'Instant',
            'color_theme' => $request->color_theme ?? 'blue',
            'instructions_bn' => $request->instructions_bn,
            'instructions_en' => $request->instructions_en,
            'sort_order' => $request->sort_order ?? 0,
        ]);

        return redirect()->back()->with('success', "Agent Payment Method '{$method->name}' updated successfully!");
    }

    public function togglePaymentMethod($id)
    {
        $method = AgentPaymentMethod::findOrFail($id);
        $method->is_active = !$method->is_active;
        $method->save();

        return redirect()->back()->with('success', "Payment Method {$method->name} is now " . ($method->is_active ? 'Active' : 'Disabled'));
    }

    public function destroyPaymentMethod($id)
    {
        $method = AgentPaymentMethod::findOrFail($id);
        $method->delete();

        return redirect()->back()->with('success', "Payment Method removed successfully!");
    }

    /**
     * Trigger Manual Commission Conversion (Bulk or Specific Agent)
     */
    public function convertCommissions(Request $request)
    {
        $agentId = $request->agent_id;
        $params = $agentId ? ['agent_id' => $agentId] : [];
        Artisan::call('agent:convert-commissions', $params);

        if ($agentId) {
            $agent = Agent::find($agentId);
            $agentName = $agent ? $agent->name : "Agent #{$agentId}";
            return redirect()->back()->with('success', "Agent {$agentName}-এর কমিশন সাকসেসফুলি মেইন ব্যালেন্সে কনভার্ট করা হয়েছে!");
        }

        return redirect()->back()->with('success', 'সকল এজেন্টদের জমাকৃত কমিশন মেইন ব্যালেন্সে সফলভাবে কনভার্ট করা হয়েছে!');
    }

    /**
     * Deduct / Reverse Agent Commission or Working Balance
     */
    public function deductCommission(Request $request)
    {
        $request->validate([
            'agent_id' => 'required|exists:agents,id',
            'amount' => 'required|numeric|min:0.01',
            'deduct_from' => 'required|in:commission_balance,balance',
            'reason' => 'required|string|max:500',
        ]);

        $amount = round((float) $request->amount, 2);
        $deductFrom = $request->deduct_from;
        $reason = trim($request->reason);

        try {
            $agentName = '';
            $agentCode = '';
            $newBalance = 0;

            DB::transaction(function () use ($request, $amount, $deductFrom, $reason, &$agentName, &$agentCode, &$newBalance) {
                $lockedAgent = Agent::where('id', $request->agent_id)->lockForUpdate()->firstOrFail();
                $agentName = $lockedAgent->name;
                $agentCode = $lockedAgent->code;

                if ($deductFrom === 'commission_balance') {
                    $currentComm = (float) $lockedAgent->commission_balance;
                    if ($currentComm < $amount) {
                        throw new \Exception("এজেন্ট {$agentName} ({$agentCode})-এর কমিশন ব্যালেন্স অপর্যাপ্ত। বর্তমান কমিশন: ৳" . number_format($currentComm, 2) . ", কর্তনের পরিমাণ: ৳" . number_format($amount, 2));
                    }
                    $lockedAgent->commission_balance = round($currentComm - $amount, 2);
                    $newBalance = $lockedAgent->commission_balance;
                } else {
                    $currentBal = (float) $lockedAgent->balance;
                    if ($currentBal < $amount) {
                        throw new \Exception("এজেন্ট {$agentName} ({$agentCode})-এর মেইন ব্যালেন্স অপর্যাপ্ত। বর্তমান ব্যালেন্স: ৳" . number_format($currentBal, 2) . ", কর্তনের পরিমাণ: ৳" . number_format($amount, 2));
                    }
                    $lockedAgent->balance = round($currentBal - $amount, 2);
                    $newBalance = $lockedAgent->balance;
                }

                $lockedAgent->save();

                // Update AgentProfile directly
                $profile = AgentProfile::where('agent_id', $lockedAgent->id)->first();
                if ($profile && $deductFrom === 'commission_balance') {
                    $profile->commission_balance = $lockedAgent->commission_balance;
                    $profile->save();
                }

                // Record audit transaction in AgentTransaction directly
                AgentTransaction::create([
                    'agent_id' => $lockedAgent->id,
                    'type' => 'withdraw',
                    'amount' => $amount,
                    'fine' => 0.00,
                    'commission' => $deductFrom === 'commission_balance' ? -$amount : 0.00,
                    'bonus_percentage' => 0.00,
                    'bonus_amount' => 0.00,
                    'turnover_required' => 0.00,
                    'target_user_identifier' => 'Admin Commission Deduction (' . ($deductFrom === 'commission_balance' ? 'Commission Balance' : 'Main Balance') . '): ' . $reason,
                ]);

                ActivityLog::log(
                    'Agent Commission Deducted',
                    "Admin deducted ৳{$amount} from Agent {$agentName} ({$agentCode}) [Source: {$deductFrom}]. Reason: {$reason}",
                    'admin',
                    Auth::id(),
                    Auth::user()->name ?? 'Admin'
                );
            });

            AdminAuditLog::create([
                'admin_id' => Auth::id(),
                'action' => 'DEDUCT_AGENT_COMMISSION',
                'ip_address' => $request->ip(),
                'details' => json_encode([
                    'agent_id' => $request->agent_id,
                    'amount' => $amount,
                    'deduct_from' => $deductFrom,
                    'reason' => $reason,
                ]),
            ]);

            $sourceLabel = $deductFrom === 'commission_balance' ? 'কমিশন ব্যালেন্স' : 'মেইন ব্যালেন্স';
            return redirect()->back()->with('success', "Agent {$agentName} ({$agentCode})-এর {$sourceLabel} থেকে ৳" . number_format($amount, 2) . " সফলভাবে কর্তন (Minus/Deduct) করা হয়েছে! নতুন ব্যালেন্স: ৳" . number_format($newBalance, 2));
        } catch (\Exception $e) {
            return redirect()->back()->with('error', \App\Support\SafeError::message($e));
        }
    }

    /**
     * Update Agent Commission Global Settings
     */
    public function updateCommissionSettings(Request $request)
    {
        $request->validate([
            'agent_topup_commission_rate' => 'required|numeric|min:0|max:100',
            'agent_withdraw_commission_rate' => 'required|numeric|min:0|max:100',
            'agent_auto_convert_commission' => 'required|in:1,0',
            'agent_direct_cashout_enabled' => 'nullable|in:1,0',
        ]);

        \App\Models\Setting::set('agent_topup_commission_rate', $request->agent_topup_commission_rate);
        \App\Models\Setting::set('agent_commission_rate', $request->agent_topup_commission_rate);
        \App\Models\Setting::set('agent_withdraw_commission_rate', $request->agent_withdraw_commission_rate);
        \App\Models\Setting::set('agent_auto_convert_commission', $request->agent_auto_convert_commission);
        if ($request->has('agent_direct_cashout_enabled')) {
            \App\Models\Setting::set('agent_direct_cashout_enabled', $request->agent_direct_cashout_enabled === '1' ? '1' : '0');
        }

        return redirect()->back()->with('success', 'এজেন্ট কমিশন ও অটো কনভার্ট সেটিংস সফলভাবে আপডেট করা হয়েছে!');
    }

    /**
     * Admin LoginAs (Impersonate Agent)
     */
    public function loginAs($id)
    {
        $agent = Agent::findOrFail($id);
        $adminId = Auth::guard('admin')->id() ?? Auth::id();

        Auth::guard('agent')->login($agent);
        session(['impersonating' => true]);

        ActivityLog::log('Admin LoginAs Agent', "Admin impersonated Agent: {$agent->username}", 'admin', $adminId, Auth::guard('admin')->user()->name ?? 'Admin');

        return redirect()->route('agent.dashboard')->with('success', "এডমিন হিসেবে Agent @{$agent->username} পোর্টালে সফলভাবে প্রবেশ করেছেন!");
    }

    /**
     * Agent Top-Up & Transaction History
     */
    public function topupHistory(Request $request)
    {
        $baseQuery = AgentTransaction::with(['agentProfile', 'agent'])->latest();

        if ($request->filled('search')) {
            $search = trim($request->search);
            $baseQuery->where(function($q) use ($search) {
                $q->where('target_user_identifier', 'like', "%{$search}%")
                  ->orWhere('id', 'like', "%{$search}%")
                  ->orWhereHas('agent', function($aq) use ($search) {
                      $aq->where('name', 'like', "%{$search}%")
                        ->orWhere('username', 'like', "%{$search}%")
                        ->orWhere('code', 'like', "%{$search}%")
                        ->orWhere('phone', 'like', "%{$search}%");
                  })
                  ->orWhereHas('agentProfile', function($pq) use ($search) {
                      $pq->where('agent_code', 'like', "%{$search}%")
                        ->orWhereHas('agent', function($aq) use ($search) {
                            $aq->where('name', 'like', "%{$search}%")
                              ->orWhere('username', 'like', "%{$search}%")
                              ->orWhere('code', 'like', "%{$search}%");
                        });
                  });
            });
        }

        if ($request->filled('date')) {
            if ($request->date === 'today') {
                $baseQuery->whereBetween('created_at', \App\Helpers\DateHelper::getBdTodayRange());
            } elseif ($request->date === 'week') {
                $baseQuery->whereBetween('created_at', \App\Helpers\DateHelper::getBdDaysRange(7));
            } elseif ($request->date === 'month') {
                $baseQuery->whereBetween('created_at', \App\Helpers\DateHelper::getBdThisMonthRange());
            }
        }

        if ($request->filled('start_date') && $request->filled('end_date')) {
            $startDate = \Carbon\Carbon::parse($request->start_date . ' 00:00:00', 'Asia/Dhaka');
            $endDate = \Carbon\Carbon::parse($request->end_date . ' 23:59:59', 'Asia/Dhaka');
            $baseQuery->whereBetween('created_at', [$startDate, $endDate]);
        }

        // Filtered Summary calculated dynamically from currently active query filters (without locking to single type)
        $filteredSummary = [
            'total_count'      => (clone $baseQuery)->count(),
            'total_amount'     => (float) (clone $baseQuery)->sum('amount'),
            'topup_count'      => (clone $baseQuery)->where('type', 'deposit')->count(),
            'topup_amount'     => (float) (clone $baseQuery)->where('type', 'deposit')->sum('amount'),
            'withdraw_count'   => (clone $baseQuery)->where('type', 'withdraw')->count(),
            'withdraw_amount'  => (float) (clone $baseQuery)->where('type', 'withdraw')->sum('amount'),
            'total_commission' => (float) (clone $baseQuery)->sum('commission'),
            'net_volume'       => (float) ((clone $baseQuery)->where('type', 'deposit')->sum('amount') - (clone $baseQuery)->where('type', 'withdraw')->sum('amount')),
        ];

        // Specific Type Filter applied cleanly to paginated query
        $query = clone $baseQuery;
        if ($request->filled('type') && $request->type !== 'all') {
            $query->where('type', $request->type);
        }

        $transactions = $query->paginate(20)->withQueryString();

        $stats = [
            'total_topup'      => (float) AgentTransaction::where('type', 'deposit')->sum('amount'),
            'today_topup'      => (float) AgentTransaction::where('type', 'deposit')->whereBetween('created_at', \App\Helpers\DateHelper::getBdTodayRange())->sum('amount'),
            'total_withdraw'   => (float) AgentTransaction::where('type', 'withdraw')->sum('amount'),
            'today_withdraw'   => (float) AgentTransaction::where('type', 'withdraw')->whereBetween('created_at', \App\Helpers\DateHelper::getBdTodayRange())->sum('amount'),
            'total_commission' => (float) AgentTransaction::sum('commission'),
            'total_count'      => AgentTransaction::count(),
        ];

        return view('admin.agent_topups', compact('transactions', 'stats', 'filteredSummary'));
    }

    /**
     * Comprehensive Agent Financial History & Commission Ledger Report
     */
    public function financialHistory(Request $request)
    {
        $allAgents = Agent::orderBy('name')->get();

        $selectedAgentId = $request->agent_id;
        $selectedPeriod = $request->get('period', 'all');
        $selectedType = $request->get('type', 'all');
        $search = trim($request->get('search', ''));

        $query = AgentTransaction::with(['agentProfile', 'agent'])->latest();

        if ($selectedAgentId) {
            $profileId = AgentProfile::where('agent_id', $selectedAgentId)->value('id');
            $query->where(function($q) use ($selectedAgentId, $profileId) {
                $q->where('agent_id', (int)$selectedAgentId);
                if ($profileId) {
                    $q->orWhere('agent_id', (int)$profileId);
                }
            });
        }

        if ($selectedType && $selectedType !== 'all') {
            if ($selectedType === 'topup') {
                $query->where('type', 'deposit')
                      ->where('target_user_identifier', 'not like', 'Daily Commission Conversion%')
                      ->where('target_user_identifier', 'not like', 'Admin Balance Adjustment%')
                      ->where('target_user_identifier', 'not like', 'Agent Deposit%')
                      ->where('target_user_identifier', 'not like', 'Admin Commission Deduction%');
            } elseif ($selectedType === 'withdraw') {
                $query->where('type', 'withdraw');
            } elseif ($selectedType === 'conversion') {
                $query->where('target_user_identifier', 'like', 'Daily Commission Conversion%');
            } elseif ($selectedType === 'adjustment') {
                $query->where(function($q) {
                    $q->where('target_user_identifier', 'like', 'Admin Balance Adjustment%')
                      ->orWhere('target_user_identifier', 'like', 'Admin Commission Deduction%')
                      ->orWhere('type', 'adjustment');
                });
            }
        }

        if ($search) {
            $query->where(function($q) use ($search) {
                $q->where('target_user_identifier', 'like', "%{$search}%")
                  ->orWhere('id', 'like', "%{$search}%")
                  ->orWhereHas('agentProfile.user', function($uq) use ($search) {
                      $uq->where('name', 'like', "%{$search}%")
                        ->orWhere('username', 'like', "%{$search}%")
                        ->orWhere('phone', 'like', "%{$search}%");
                  })
                  ->orWhereHas('agent', function($aq) use ($search) {
                      $aq->where('name', 'like', "%{$search}%")
                        ->orWhere('username', 'like', "%{$search}%")
                        ->orWhere('code', 'like', "%{$search}%");
                  });
            });
        }

        // Period filter (Asia/Dhaka accurate)
        if ($selectedPeriod === 'today') {
            $query->whereBetween('created_at', \App\Helpers\DateHelper::getBdTodayRange());
        } elseif ($selectedPeriod === 'yesterday') {
            $query->whereBetween('created_at', \App\Helpers\DateHelper::getBdYesterdayRange());
        } elseif ($selectedPeriod === '7days') {
            $query->whereBetween('created_at', \App\Helpers\DateHelper::getBdDaysRange(7));
        } elseif ($selectedPeriod === 'this_month') {
            $query->whereBetween('created_at', \App\Helpers\DateHelper::getBdThisMonthRange());
        } elseif ($selectedPeriod === 'last_month') {
            $query->whereBetween('created_at', \App\Helpers\DateHelper::getBdLastMonthRange());
        } elseif ($selectedPeriod === 'custom' && $request->filled('start_date') && $request->filled('end_date')) {
            $startDate = \Carbon\Carbon::parse($request->start_date . ' 00:00:00', 'Asia/Dhaka');
            $endDate = \Carbon\Carbon::parse($request->end_date . ' 23:59:59', 'Asia/Dhaka');
            $query->whereBetween('created_at', [$startDate, $endDate]);
        }

        // Summary metrics
        $bdTodayRange = \App\Helpers\DateHelper::getBdTodayRange();

        $todayTopup = (float) AgentTransaction::where('type', 'deposit')
            ->where('target_user_identifier', 'not like', 'Daily Commission Conversion%')
            ->where('target_user_identifier', 'not like', 'Admin Balance Adjustment%')
            ->where('target_user_identifier', 'not like', 'Agent Deposit%')
            ->where('target_user_identifier', 'not like', 'Admin Commission Deduction%')
            ->whereBetween('created_at', $bdTodayRange)
            ->sum('amount');

        $totalTopup = (float) AgentTransaction::where('type', 'deposit')
            ->where('target_user_identifier', 'not like', 'Daily Commission Conversion%')
            ->where('target_user_identifier', 'not like', 'Admin Balance Adjustment%')
            ->where('target_user_identifier', 'not like', 'Agent Deposit%')
            ->where('target_user_identifier', 'not like', 'Admin Commission Deduction%')
            ->sum('amount');

        $todayCommission = (float) AgentTransaction::whereIn('type', ['deposit', 'withdraw'])
            ->where('target_user_identifier', 'not like', 'Daily Commission Conversion%')
            ->where('target_user_identifier', 'not like', 'Admin Balance Adjustment%')
            ->where('target_user_identifier', 'not like', 'Agent Deposit%')
            ->whereBetween('created_at', $bdTodayRange)
            ->sum('commission');

        $totalCommission = (float) AgentTransaction::whereIn('type', ['deposit', 'withdraw'])
            ->where('target_user_identifier', 'not like', 'Daily Commission Conversion%')
            ->where('target_user_identifier', 'not like', 'Admin Balance Adjustment%')
            ->where('target_user_identifier', 'not like', 'Agent Deposit%')
            ->sum('commission');

        $todayPurchases = (float) AgentDeposit::where('status', 'approved')->whereBetween('created_at', $bdTodayRange)->sum('amount');
        $totalPurchases = (float) AgentDeposit::where('status', 'approved')->sum('amount');

        $totalConverted = (float) AgentTransaction::where('target_user_identifier', 'like', 'Daily Commission Conversion%')->sum('amount');
        $totalDeducted = (float) AgentTransaction::where('target_user_identifier', 'like', 'Admin Commission Deduction%')->sum('amount');

        $transactions = $query->paginate(25)->withQueryString();

        return view('admin.agent_financial_history', compact(
            'allAgents', 'selectedAgentId', 'selectedPeriod', 'selectedType', 'search',
            'transactions', 'todayTopup', 'totalTopup', 'todayCommission', 'totalCommission',
            'todayPurchases', 'totalPurchases', 'totalConverted', 'totalDeducted'
        ));
    }
}
