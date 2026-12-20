@extends('layouts.admin')

@section('title', 'Payment Gateway')
@section('page_title', 'Payment Gateway (Automatic Deposit & Withdrawal)')
@section('page_description', 'Switch between the existing manual system and the MHPay automatic gateway, configure credentials and monitor gateway transactions.')

@section('content')
@php
    $badge = [
        'success' => 'bg-emerald-500/15 text-emerald-500',
        'pending' => 'bg-amber-500/15 text-amber-500',
        'manual_pending' => 'bg-orange-500/15 text-orange-500',
        'initiating' => 'bg-amber-500/15 text-amber-500',
        'submitting' => 'bg-amber-500/15 text-amber-500',
        'submit_unknown' => 'bg-orange-500/15 text-orange-500',
        'needs_review' => 'bg-rose-500/15 text-rose-500',
        'failed' => 'bg-gray-500/15 text-gray-400',
        'cancelled' => 'bg-gray-500/15 text-gray-400',
        'expired' => 'bg-gray-500/15 text-gray-400',
    ];
@endphp

<div class="space-y-6">
    {{-- MODE + CONFIG --}}
    <form action="{{ route('admin.payment-gateway.update') }}" method="POST" class="bg-white dark:bg-slate-800 rounded-2xl border border-gray-200 dark:border-slate-700 p-5 space-y-5">
        @csrf

        <div class="pb-4 border-b border-gray-100 dark:border-slate-700 space-y-4">
            <input type="hidden" name="auto_mode_controls" value="1">
            <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-2">
                <div>
                    <h3 class="text-base font-black text-gray-900 dark:text-white">Entrepreneur Auto System Controls</h3>
                    <p class="text-xs text-gray-500 dark:text-slate-400 mt-1">
                        Control <b>Auto Deposit</b> and <b>Auto Withdraw</b> independently. When either control is OFF, players continue using the existing <b>Manual System</b> for that service. Agent cash-out and pending manual requests remain unaffected.
                    </p>
                </div>
                @if(!$configured)
                    <span class="px-3 py-1 rounded-xl text-[11px] font-bold bg-amber-500/15 text-amber-500 shrink-0">
                        Configure API Key &amp; Domain to enable Auto Mode
                    </span>
                @endif
            </div>

            <div class="grid grid-cols-1 md:grid-cols-2 gap-4" x-data="{ autoDeposit: {{ $autoDepositEnabled ? 'true' : 'false' }}, autoWithdraw: {{ $autoWithdrawEnabled ? 'true' : 'false' }} }">
                {{-- Auto Deposit Switch --}}
                <div class="p-4 rounded-xl border border-gray-200 dark:border-slate-700 bg-gray-50 dark:bg-slate-900/60 flex items-center justify-between gap-3">
                    <div>
                        <div class="flex items-center gap-2">
                            <span class="text-xs font-black text-gray-900 dark:text-white">Auto Deposit System</span>
                            <span class="px-2 py-0.5 rounded-full text-[10px] font-black"
                                  :class="autoDeposit ? 'bg-emerald-500/15 text-emerald-500' : 'bg-sky-500/15 text-sky-500'"
                                  x-text="autoDeposit ? 'AUTO ON' : 'OFF (MANUAL)'">
                                {{ $autoDepositEnabled ? 'AUTO ON' : 'OFF (MANUAL)' }}
                            </span>
                        </div>
                        <p class="text-[11px] text-gray-500 dark:text-slate-400 mt-1">
                            ON uses MHPay automatic deposit checkout; OFF keeps manual deposit methods active.
                        </p>
                    </div>
                    <label class="relative inline-flex items-center cursor-pointer shrink-0">
                        <input type="checkbox" name="auto_deposit_enabled" value="1" x-model="autoDeposit" {{ $autoDepositEnabled ? 'checked' : '' }} class="sr-only peer">
                        <div class="w-11 h-6 bg-gray-300 peer-focus:outline-none rounded-full peer dark:bg-slate-700 peer-checked:after:translate-x-full peer-checked:after:border-white after:content-[''] after:absolute after:top-[2px] after:left-[2px] after:bg-white after:border-gray-300 after:border after:rounded-full after:h-5 after:w-5 after:transition-all dark:border-gray-600 peer-checked:bg-emerald-500"></div>
                    </label>
                </div>

                {{-- Auto Withdraw Switch --}}
                <div class="p-4 rounded-xl border border-gray-200 dark:border-slate-700 bg-gray-50 dark:bg-slate-900/60 flex items-center justify-between gap-3">
                    <div>
                        <div class="flex items-center gap-2">
                            <span class="text-xs font-black text-gray-900 dark:text-white">Auto Withdraw System</span>
                            <span class="px-2 py-0.5 rounded-full text-[10px] font-black"
                                  :class="autoWithdraw ? 'bg-emerald-500/15 text-emerald-500' : 'bg-sky-500/15 text-sky-500'"
                                  x-text="autoWithdraw ? 'AUTO ON' : 'OFF (MANUAL)'">
                                {{ $autoWithdrawEnabled ? 'AUTO ON' : 'OFF (MANUAL)' }}
                            </span>
                        </div>
                        <p class="text-[11px] text-gray-500 dark:text-slate-400 mt-1">
                            ON routes payouts via MHPay automatic withdrawal; OFF keeps manual withdrawal &amp; agent cash-out active.
                        </p>
                    </div>
                    <label class="relative inline-flex items-center cursor-pointer shrink-0">
                        <input type="checkbox" name="auto_withdraw_enabled" value="1" x-model="autoWithdraw" {{ $autoWithdrawEnabled ? 'checked' : '' }} class="sr-only peer">
                        <div class="w-11 h-6 bg-gray-300 peer-focus:outline-none rounded-full peer dark:bg-slate-700 peer-checked:after:translate-x-full peer-checked:after:border-white after:content-[''] after:absolute after:top-[2px] after:left-[2px] after:bg-white after:border-gray-300 after:border after:rounded-full after:h-5 after:w-5 after:transition-all dark:border-gray-600 peer-checked:bg-emerald-500"></div>
                    </label>
                </div>
            </div>
        </div>

        <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
            <div>
                <label class="block text-xs font-bold text-gray-700 dark:text-slate-300 mb-1">Branch API Key</label>
                <input type="password" name="api_key" autocomplete="new-password" placeholder="{{ $cfg['api_key_mask'] ? 'Saved: ' . $cfg['api_key_mask'] . ' (leave blank to keep)' : 'mhp_live_…' }}"
                       class="w-full bg-gray-50 dark:bg-slate-900 border border-gray-200 dark:border-slate-700 text-xs font-mono text-gray-900 dark:text-white rounded-xl p-3">
                <p class="text-[10px] text-gray-400 mt-1">Portal → Branches. Stored encrypted; sent as <code>Authorization: Bearer</code>.</p>
            </div>
            <div>
                <label class="block text-xs font-bold text-gray-700 dark:text-slate-300 mb-1">Webhook Signing Secret (account)</label>
                <input type="password" name="webhook_secret" autocomplete="new-password" placeholder="{{ $cfg['webhook_secret_mask'] ? 'Saved: ' . $cfg['webhook_secret_mask'] . ' (leave blank to keep)' : 'whsec_… (required for webhooks)' }}"
                       class="w-full bg-gray-50 dark:bg-slate-900 border border-gray-200 dark:border-slate-700 text-xs font-mono text-gray-900 dark:text-white rounded-xl p-3">
                <label class="inline-flex items-center gap-1 text-[10px] text-gray-400 mt-1"><input type="checkbox" name="clear_webhook_secret" value="1"> Clear saved secret</label>
                <p class="text-[10px] text-gray-400">Portal → API Settings → Regenerate Secret. Unsigned webhooks are rejected; without a secret, payments are still confirmed by the return page and the 1-minute reconcile job.</p>
            </div>
            <div>
                <label class="block text-xs font-bold text-gray-700 dark:text-slate-300 mb-1">Branch Webhook Secret (optional)</label>
                <input type="password" name="branch_webhook_secret" autocomplete="new-password" placeholder="{{ $cfg['branch_secret_mask'] ? 'Saved: ' . $cfg['branch_secret_mask'] . ' (leave blank to keep)' : 'whsec_br_… (only if generated for this Branch)' }}"
                       class="w-full bg-gray-50 dark:bg-slate-900 border border-gray-200 dark:border-slate-700 text-xs font-mono text-gray-900 dark:text-white rounded-xl p-3">
                <label class="inline-flex items-center gap-1 text-[10px] text-gray-400 mt-1"><input type="checkbox" name="clear_branch_webhook_secret" value="1"> Clear saved secret</label>
                <p class="text-[10px] text-gray-400">Signs withdrawal webhooks and withdrawal requests for this Branch when set.</p>
            </div>
            <div>
                <label class="block text-xs font-bold text-gray-700 dark:text-slate-300 mb-1">Withdrawal Request Signing</label>
                <select name="sign_withdraw" class="w-full bg-gray-50 dark:bg-slate-900 border border-gray-200 dark:border-slate-700 text-xs font-bold text-gray-900 dark:text-white rounded-xl p-3">
                    <option value="0" {{ !$cfg['sign_withdraw'] ? 'selected' : '' }}>OFF</option>
                    <option value="1" {{ $cfg['sign_withdraw'] ? 'selected' : '' }}>ON (HMAC-signed payout requests)</option>
                </select>
                <p class="text-[10px] text-gray-400 mt-1">Turn ON if "Require HMAC Signature on Withdrawal API" is enabled in the MHPAY portal. Uses the Branch secret, else the account secret.</p>
            </div>
            <div>
                <label class="block text-xs font-bold text-gray-700 dark:text-slate-300 mb-1">API Base URL</label>
                <input type="url" name="base_url" value="{{ $cfg['base_url'] }}" required class="w-full bg-gray-50 dark:bg-slate-900 border border-gray-200 dark:border-slate-700 text-xs font-mono text-gray-900 dark:text-white rounded-xl p-3">
            </div>
            <div>
                <label class="block text-xs font-bold text-gray-700 dark:text-slate-300 mb-1">Whitelisted Domain (Origin)</label>
                <input type="url" name="origin" value="{{ $cfg['origin'] }}" required class="w-full bg-gray-50 dark:bg-slate-900 border border-gray-200 dark:border-slate-700 text-xs font-mono text-gray-900 dark:text-white rounded-xl p-3">
                <p class="text-[10px] text-gray-400 mt-1">Must match the Branch website domain in the MHPAY portal (sent as <code>X-Domain</code>).</p>
            </div>
            <div class="grid grid-cols-2 gap-3">
                <div>
                    <label class="block text-xs font-bold text-gray-700 dark:text-slate-300 mb-1">Currency</label>
                    <input type="text" value="BDT" disabled class="w-full bg-gray-100 dark:bg-slate-900 border border-gray-200 dark:border-slate-700 text-xs font-bold text-gray-500 rounded-xl p-3">
                </div>
                <div>
                    <label class="block text-xs font-bold text-gray-700 dark:text-slate-300 mb-1">Session Expiry (min, 1–1440)</label>
                    <input type="number" name="expiry_minutes" min="1" max="1440" value="{{ $cfg['expiry'] }}" required class="w-full bg-gray-50 dark:bg-slate-900 border border-gray-200 dark:border-slate-700 text-xs font-bold text-gray-900 dark:text-white rounded-xl p-3">
                </div>
            </div>
            <div class="grid grid-cols-2 gap-3">
                <div>
                    <label class="block text-xs font-bold text-gray-700 dark:text-slate-300 mb-1">Min Deposit (৳)</label>
                    <input type="number" step="0.01" min="1" name="deposit_min" value="{{ $cfg['deposit_min'] }}" required class="w-full bg-gray-50 dark:bg-slate-900 border border-gray-200 dark:border-slate-700 text-xs font-bold text-gray-900 dark:text-white rounded-xl p-3">
                </div>
                <div>
                    <label class="block text-xs font-bold text-gray-700 dark:text-slate-300 mb-1">Max Deposit (৳)</label>
                    <input type="number" step="0.01" min="1" name="deposit_max" value="{{ $cfg['deposit_max'] }}" required class="w-full bg-gray-50 dark:bg-slate-900 border border-gray-200 dark:border-slate-700 text-xs font-bold text-gray-900 dark:text-white rounded-xl p-3">
                </div>
            </div>
        </div>

        <div class="text-[11px] text-gray-500 dark:text-slate-400 bg-gray-50 dark:bg-slate-900 rounded-xl p-3">
            Webhook / callback URL (sent automatically with every payment): <code class="font-mono text-amber-500">{{ $webhookUrl }}</code><br>
            Also set it as the Webhook URL in Portal → API Settings (and as the Branch Withdraw Webhook URL).
            @unless($webhookOnBranchDomain)
                <br><span class="text-rose-400">This URL is not on the Branch domain, so it is not sent as the payout callbackUrl and MHPAY will skip it as a Branch Withdraw Webhook URL. Payout status is still polled every minute.</span>
            @endunless
            <br>
            Payout limits and required account fields come from the gateway's <code>/payment/withdraw/methods</code>.
        </div>

        <div class="flex items-center justify-end gap-3">
            <button type="submit" class="px-5 py-2.5 bg-amber-400 hover:bg-amber-500 text-slate-950 font-bold text-xs rounded-xl shadow">Save Settings</button>
        </div>
    </form>

    @if($configured)
    <form action="{{ route('admin.payment-gateway.test') }}" method="POST" class="flex justify-end -mt-3">
        @csrf
        <button type="submit" class="px-4 py-2 bg-sky-500/10 hover:bg-sky-500 text-sky-500 hover:text-white font-bold text-xs rounded-xl border border-sky-500/20">Test Connection</button>
    </form>
    @endif

    {{-- TRANSACTIONS --}}
    <div class="bg-white dark:bg-slate-800 rounded-2xl border border-gray-200 dark:border-slate-700 p-5">
        <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3 mb-4">
            <h3 class="text-base font-black text-gray-900 dark:text-white">
                Gateway Transactions
                @if($reviewCount > 0)
                    <span class="ml-2 px-2 py-0.5 text-[10px] font-black rounded-full bg-rose-500 text-white">{{ $reviewCount }} need review</span>
                @endif
            </h3>
            <form method="GET" class="flex gap-2">
                <select name="type" class="bg-gray-50 dark:bg-slate-900 border border-gray-200 dark:border-slate-700 text-xs text-gray-900 dark:text-white rounded-xl p-2">
                    <option value="">All types</option>
                    <option value="deposit" {{ request('type') === 'deposit' ? 'selected' : '' }}>Deposits</option>
                    <option value="withdraw" {{ request('type') === 'withdraw' ? 'selected' : '' }}>Withdrawals</option>
                </select>
                <select name="status" class="bg-gray-50 dark:bg-slate-900 border border-gray-200 dark:border-slate-700 text-xs text-gray-900 dark:text-white rounded-xl p-2">
                    <option value="">All statuses</option>
                    @foreach(array_keys($badge) as $s)
                        <option value="{{ $s }}" {{ request('status') === $s ? 'selected' : '' }}>{{ $s }}</option>
                    @endforeach
                </select>
                <button class="px-3 py-2 bg-slate-900 text-white text-xs font-bold rounded-xl">Filter</button>
            </form>
        </div>

        <div class="overflow-x-auto">
            <table class="w-full text-xs">
                <thead>
                    <tr class="text-left text-gray-500 dark:text-slate-400 border-b border-gray-100 dark:border-slate-700">
                        <th class="py-2 px-2">Date</th>
                        <th class="py-2 px-2">Type</th>
                        <th class="py-2 px-2">Player</th>
                        <th class="py-2 px-2">Amount</th>
                        <th class="py-2 px-2">Reference</th>
                        <th class="py-2 px-2">Gateway Ref</th>
                        <th class="py-2 px-2">Status</th>
                        <th class="py-2 px-2 text-right">Actions</th>
                    </tr>
                </thead>
                <tbody>
                @forelse($transactions as $tx)
                    <tr class="border-b border-gray-50 dark:border-slate-700/50 text-gray-800 dark:text-slate-200 align-top">
                        <td class="py-2 px-2 whitespace-nowrap">{{ $tx->created_at->format('d M Y H:i') }}</td>
                        <td class="py-2 px-2 font-bold">{{ ucfirst($tx->type) }}{{ $tx->method_name ? ' · ' . $tx->method_name : '' }}{{ $tx->payment_type ? ' (' . $tx->payment_type . ')' : '' }}</td>
                        <td class="py-2 px-2">{{ $tx->player->username ?? ('#' . $tx->player_id) }}</td>
                        <td class="py-2 px-2 font-bold">৳{{ number_format((float) $tx->amount, 2) }}</td>
                        <td class="py-2 px-2 font-mono">{{ $tx->reference }}</td>
                        <td class="py-2 px-2 font-mono text-[10px]">{{ $tx->tracking_uuid ?? $tx->request_ref ?? '—' }}{{ $tx->customer_trx_id ? ' / ' . $tx->customer_trx_id : '' }}</td>
                        <td class="py-2 px-2">
                            <span class="px-2 py-0.5 rounded-full font-bold {{ $badge[$tx->status] ?? 'bg-gray-500/15 text-gray-400' }}">{{ $tx->status === 'manual_pending' ? 'Manual Pending' : $tx->status }}</span>
                            @if($tx->gateway_status)<div class="text-[10px] text-gray-400 mt-0.5">gw: {{ $tx->gateway_status }}</div>@endif
                            @if(($tx->webhook_events_count ?? 0) > 0)<div class="text-[10px] text-sky-400 mt-0.5">webhooks: {{ $tx->webhook_events_count }}{{ $tx->last_webhook_event ? ' (' . $tx->last_webhook_event . ')' : '' }}</div>@endif
                            @if($tx->last_error)<div class="text-[10px] text-rose-400 mt-0.5 max-w-xs break-words">{{ \Illuminate\Support\Str::limit($tx->last_error, 140) }}</div>@endif
                        </td>
                        <td class="py-2 px-2 text-right whitespace-nowrap">
                            @if(!$tx->isTerminal())
                                <form action="{{ route('admin.payment-gateway.recheck', $tx->id) }}" method="POST" class="inline">
                                    @csrf
                                    <button class="px-2 py-1 bg-sky-500/10 text-sky-500 hover:bg-sky-500 hover:text-white rounded-lg font-bold">Re-check</button>
                                </form>
                            @endif
                            @if($tx->type === 'withdraw' && $tx->status === 'needs_review' && auth('admin')->user()?->isSuperAdmin())
                                <form action="{{ route('admin.payment-gateway.resolve', $tx->id) }}" method="POST" class="inline-flex gap-1 mt-1"
                                      onsubmit="return confirm('Confirm after checking the MHPay dashboard. This cannot be undone.');">
                                    @csrf
                                    <input type="text" name="note" required maxlength="300" placeholder="Note (MHPay status)" class="w-32 bg-gray-50 dark:bg-slate-900 border border-gray-200 dark:border-slate-700 rounded-lg p-1 text-[10px]">
                                    <button name="resolution" value="paid" class="px-2 py-1 bg-emerald-500/10 text-emerald-500 rounded-lg font-bold">Mark Paid</button>
                                    <button name="resolution" value="refund" class="px-2 py-1 bg-rose-500/10 text-rose-500 rounded-lg font-bold">Refund</button>
                                </form>
                            @endif
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="8" class="py-6 text-center text-gray-400">No gateway transactions yet.</td></tr>
                @endforelse
                </tbody>
            </table>
        </div>
        <div class="mt-4">{{ $transactions->links() }}</div>
    </div>
</div>
@endsection
