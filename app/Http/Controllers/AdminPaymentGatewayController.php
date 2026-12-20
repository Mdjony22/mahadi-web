<?php

namespace App\Http\Controllers;

use App\Models\ActivityLog;
use App\Models\AdminAuditLog;
use App\Models\GatewayTransaction;
use App\Models\Setting;
use App\Services\MhPay\AutoPaymentService;
use App\Services\MhPay\MhPayClient;
use App\Services\MhPay\MhPayConfig;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Cache;

/**
 * Admin > Payment Gateway: Manual/Automatic mode switch, MHPay configuration,
 * gateway transaction monitor and review actions.
 */
class AdminPaymentGatewayController extends Controller
{
    public function __construct(private AutoPaymentService $service)
    {
    }

    public function index(Request $request)
    {
        $query = GatewayTransaction::with('player:id,username,phone')->latest();
        if ($request->filled('type') && in_array($request->type, ['deposit', 'withdraw'], true)) {
            $query->where('type', $request->type);
        }
        if ($request->filled('status')) {
            $query->where('status', (string) $request->status);
        }

        return view('admin.payment_gateway.index', [
            'transactions' => $query->paginate(30)->withQueryString(),
            'reviewCount' => GatewayTransaction::where('status', GatewayTransaction::STATUS_NEEDS_REVIEW)->count(),
            'manualEnabled' => MhPayConfig::manualEnabled(),
            'autoDepositEnabled' => MhPayConfig::autoDepositEnabled(),
            'autoWithdrawEnabled' => MhPayConfig::autoWithdrawEnabled(),
            'configured' => MhPayConfig::isConfigured(),
            'cfg' => [
                'base_url' => Setting::get(MhPayConfig::KEY_BASE_URL, '') ?: MhPayConfig::DEFAULT_BASE_URL,
                'origin' => Setting::get(MhPayConfig::KEY_ORIGIN, '') ?: config('app.url'),
                'currency' => MhPayConfig::currency(),
                'expiry' => MhPayConfig::expiryMinutes(),
                'deposit_min' => MhPayConfig::depositMin(),
                'deposit_max' => MhPayConfig::depositMax(),
                'api_key_mask' => MhPayConfig::mask(MhPayConfig::apiKey()),
                'webhook_secret_mask' => MhPayConfig::mask(MhPayConfig::webhookSecret()),
                'branch_secret_mask' => MhPayConfig::mask(MhPayConfig::branchWebhookSecret()),
                'sign_withdraw' => MhPayConfig::signWithdrawRequests(),
            ],
            'webhookUrl' => $this->service->webhookUrl(),
            'webhookOnBranchDomain' => MhPayConfig::isOnBranchDomain($this->service->webhookUrl()),
        ]);
    }

    public function update(Request $request)
    {
        $data = $request->validate([
            'auto_mode_controls' => 'nullable|in:0,1',
            'auto_deposit_enabled' => 'nullable|in:0,1',
            'auto_withdraw_enabled' => 'nullable|in:0,1',
            'manual_enabled' => 'nullable|in:0,1',
            'base_url' => 'required|url|starts_with:https://|max:255',
            'origin' => 'required|url|max:255',
            'api_key' => 'nullable|string|max:255',
            'webhook_secret' => 'nullable|string|max:255',
            'clear_webhook_secret' => 'nullable|in:1',
            'branch_webhook_secret' => 'nullable|string|max:255',
            'clear_branch_webhook_secret' => 'nullable|in:1',
            'sign_withdraw' => 'nullable|in:0,1',
            'expiry_minutes' => 'required|integer|min:1|max:1440',
            'deposit_min' => 'required|numeric|min:1',
            'deposit_max' => 'required|numeric|gte:deposit_min',
        ]);

        // Blank secret fields keep the stored value
        if (trim((string) ($data['api_key'] ?? '')) !== '') {
            MhPayConfig::storeSecret(MhPayConfig::KEY_API_KEY, trim($data['api_key']));
        }
        if (($data['clear_webhook_secret'] ?? null) === '1') {
            MhPayConfig::storeSecret(MhPayConfig::KEY_WEBHOOK_SECRET, '');
        } elseif (trim((string) ($data['webhook_secret'] ?? '')) !== '') {
            MhPayConfig::storeSecret(MhPayConfig::KEY_WEBHOOK_SECRET, trim($data['webhook_secret']));
        }
        if (($data['clear_branch_webhook_secret'] ?? null) === '1') {
            MhPayConfig::storeSecret(MhPayConfig::KEY_BRANCH_WEBHOOK_SECRET, '');
        } elseif (trim((string) ($data['branch_webhook_secret'] ?? '')) !== '') {
            MhPayConfig::storeSecret(MhPayConfig::KEY_BRANCH_WEBHOOK_SECRET, trim($data['branch_webhook_secret']));
        }

        $signWithdraw = ($data['sign_withdraw'] ?? '0') === '1';
        if ($signWithdraw && MhPayConfig::withdrawSigningSecret() === '') {
            return redirect()->back()->with('error', 'Save the Webhook Signing Secret (or Branch Webhook Secret) before enabling withdrawal request signing.');
        }

        Setting::set(MhPayConfig::KEY_BASE_URL, rtrim($data['base_url'], '/'));
        Setting::set(MhPayConfig::KEY_ORIGIN, rtrim($data['origin'], '/'));
        Setting::set(MhPayConfig::KEY_SIGN_WITHDRAW, $signWithdraw ? '1' : '0');
        Setting::set(MhPayConfig::KEY_EXPIRY, (string) (int) $data['expiry_minutes']);
        Setting::set(MhPayConfig::KEY_DEPOSIT_MIN, (string) (float) $data['deposit_min']);
        Setting::set(MhPayConfig::KEY_DEPOSIT_MAX, (string) (float) $data['deposit_max']);
        Cache::forget('mhpay_withdraw_methods');
        Cache::forget('mhpay_withdraw_methods_last_ok');
        Cache::forget('mhpay_deposit_gateways');
        Cache::forget('mhpay_deposit_gateways_last_ok');

        $previousManual = MhPayConfig::manualEnabled() ? '1' : '0';
        $previousAutoDeposit = MhPayConfig::autoDepositEnabled() ? '1' : '0';
        $previousAutoWithdraw = MhPayConfig::autoWithdrawEnabled() ? '1' : '0';

        // Support independent toggle switches from UI while preserving legacy manual_enabled API callers
        if ($request->boolean('auto_mode_controls')) {
            $autoDeposit = $request->boolean('auto_deposit_enabled') ? '1' : '0';
            $autoWithdraw = $request->boolean('auto_withdraw_enabled') ? '1' : '0';
        } elseif (array_key_exists('manual_enabled', $data) && $data['manual_enabled'] !== null) {
            $legacyAuto = $data['manual_enabled'] === '0' ? '1' : '0';
            $autoDeposit = $request->has('auto_deposit_enabled')
                ? ($request->boolean('auto_deposit_enabled') ? '1' : '0')
                : $legacyAuto;
            $autoWithdraw = $request->has('auto_withdraw_enabled')
                ? ($request->boolean('auto_withdraw_enabled') ? '1' : '0')
                : $legacyAuto;
        } else {
            $autoDeposit = $request->has('auto_deposit_enabled')
                ? ($request->boolean('auto_deposit_enabled') ? '1' : '0')
                : $previousAutoDeposit;
            $autoWithdraw = $request->has('auto_withdraw_enabled')
                ? ($request->boolean('auto_withdraw_enabled') ? '1' : '0')
                : $previousAutoWithdraw;
        }

        // Enabling either Auto Deposit or Auto Withdraw requires a configured gateway
        if (($autoDeposit === '1' || $autoWithdraw === '1') && !MhPayConfig::isConfigured()) {
            return redirect()->back()->with('error', 'Save the Branch API key and a valid domain before turning Auto Deposit or Auto Withdraw ON.');
        }

        $nextManual = ($autoDeposit === '1' || $autoWithdraw === '1') ? '0' : '1';
        Setting::set(MhPayConfig::KEY_AUTO_DEPOSIT_ENABLED, $autoDeposit);
        Setting::set(MhPayConfig::KEY_AUTO_WITHDRAW_ENABLED, $autoWithdraw);
        Setting::set(MhPayConfig::KEY_MANUAL_ENABLED, $nextManual);

        $this->audit($request, 'PAYMENT_GATEWAY_SETTINGS_UPDATE', null, [
            'manual_enabled' => ['from' => $previousManual, 'to' => $nextManual],
            'auto_deposit_enabled' => ['from' => $previousAutoDeposit, 'to' => $autoDeposit],
            'auto_withdraw_enabled' => ['from' => $previousAutoWithdraw, 'to' => $autoWithdraw],
            'api_key_changed' => trim((string) ($data['api_key'] ?? '')) !== '',
            'webhook_secret_changed' => trim((string) ($data['webhook_secret'] ?? '')) !== '' || ($data['clear_webhook_secret'] ?? null) === '1',
            'branch_webhook_secret_changed' => trim((string) ($data['branch_webhook_secret'] ?? '')) !== '' || ($data['clear_branch_webhook_secret'] ?? null) === '1',
            'sign_withdraw' => $signWithdraw,
        ]);

        $depositLabel = $autoDeposit === '1' ? 'AUTO ON' : 'MANUAL';
        $withdrawLabel = $autoWithdraw === '1' ? 'AUTO ON' : 'MANUAL';

        return redirect()->back()->with('success', "Payment gateway settings saved. Deposit: {$depositLabel} | Withdraw: {$withdrawLabel}.");
    }

    /** Test the API key + domain with GET /payment/branch-info, then list payout methods. */
    public function test(Request $request, MhPayClient $client)
    {
        if (!MhPayConfig::isConfigured()) {
            return redirect()->back()->with('error', 'Gateway is not configured.');
        }

        $res = $client->branchInfo();
        if (!$res['ok']) {
            $hint = ($res['error_code'] ?? '') === 'UNAUTHORIZED_DOMAIN'
                ? ' The domain sent (' . ($res['data']['requestDomain'] ?? MhPayConfig::origin()) . ') does not match the Branch website in the MHPAY portal.'
                : '';
            return redirect()->back()->with('error', 'Connection failed: ' . trim(($res['error_code'] ?? '') . ' ' . ($res['message'] ?? '')) . '.' . $hint);
        }

        $branch = $res['data'];
        $methods = $this->service->withdrawMethods(true);
        return redirect()->back()->with('success', sprintf(
            'Connection OK. Branch: %s (%s)%s. Payout methods: %s',
            (string) ($branch['name'] ?? '?'),
            (string) ($branch['allowedDomain'] ?? '?'),
            ($branch['isActive'] ?? true) ? '' : ' — INACTIVE',
            $methods ? implode(', ', array_column($methods, 'code')) : 'none returned'
        ));
    }

    /** Re-check a transaction with the gateway (never changes money without a verified gateway response). */
    public function recheck(Request $request, int $id)
    {
        $tx = GatewayTransaction::findOrFail($id);
        if ($tx->status === GatewayTransaction::STATUS_NEEDS_REVIEW && $tx->type === GatewayTransaction::TYPE_DEPOSIT) {
            // Allow a fresh verification attempt; amount checks still apply
            $tx->status = GatewayTransaction::STATUS_PENDING;
            $tx->save();
        }
        $tx = $this->service->sync($tx, 'admin_recheck');
        $this->audit($request, 'GATEWAY_TX_RECHECK', $tx, ['result' => $tx->status]);

        return redirect()->back()->with('success', "Transaction {$tx->reference}: {$tx->status}.");
    }

    /**
     * Resolve a payout in needs_review after checking the MHPay dashboard.
     * Super-admin only. paid => mark withdrawal approved; refund => return funds to the player.
     */
    public function resolveWithdraw(Request $request, int $id)
    {
        $admin = Auth::guard('admin')->user();
        if (!$admin || !$admin->isSuperAdmin()) {
            return redirect()->back()->with('error', 'Only a super admin can resolve payouts.');
        }
        $data = $request->validate([
            'resolution' => 'required|in:paid,refund',
            'note' => 'required|string|max:300',
        ]);

        $tx = GatewayTransaction::where('type', GatewayTransaction::TYPE_WITHDRAW)->findOrFail($id);
        if ($tx->status !== GatewayTransaction::STATUS_NEEDS_REVIEW) {
            return redirect()->back()->with('error', 'Only payouts in "needs review" can be resolved manually.');
        }

        $actor = 'admin:' . $admin->username;
        $tx = $data['resolution'] === 'paid'
            ? $this->service->completePayout($tx->id, $actor)
            : $this->service->failPayout($tx->id, 'Refunded by admin: ' . $data['note'], $actor);

        $this->audit($request, 'GATEWAY_PAYOUT_RESOLVED', $tx, ['resolution' => $data['resolution'], 'note' => $data['note']]);

        return redirect()->back()->with('success', "Payout {$tx->reference} resolved: {$tx->status}.");
    }

    private function audit(Request $request, string $action, ?GatewayTransaction $tx, array $details): void
    {
        $admin = Auth::guard('admin')->user();
        AdminAuditLog::create([
            'admin_id' => $admin?->id,
            'action' => $action,
            'target_type' => $tx ? 'GatewayTransaction' : 'Setting',
            'target_id' => $tx?->id,
            'ip_address' => $request->ip(),
            'details' => json_encode($details + ['reference' => $tx?->reference, 'admin_username' => $admin?->username]),
        ]);
        ActivityLog::log('Payment Gateway', $action . ($tx ? " {$tx->reference}" : ''), 'admin', $admin?->id, $admin?->username, $request->ip());
    }
}
