<?php

namespace App\Services\MhPay;

use App\Models\ActivityLog;
use App\Models\DepositMethod;
use App\Models\DepositRequest;
use App\Models\GatewayTransaction;
use App\Models\GatewayWebhookEvent;
use App\Models\Notification;
use App\Models\Player;
use App\Models\Setting;
use App\Models\Transaction;
use App\Models\WithdrawalRequest;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use App\Support\PlayerLang;
use Illuminate\Support\Str;

/**
 * Ledger side of the automatic gateway. Rules:
 *  - A balance is credited ONLY after GET /payment/verify returns status SUCCESS for the
 *    exact trackingUuid / externalOrderId / amount we created. Webhooks and browser redirects only
 *    trigger that verification; their payloads are never trusted.
 *  - A payout deducts the balance up-front (same rules as the manual withdrawal) and refunds it only
 *    when the gateway definitively did not accept / failed the payout.
 *  - Every state change happens inside a DB transaction with row locks on the gateway row, the
 *    withdrawal row and the player row, so retries, webhooks and the reconcile job cannot double-apply.
 */
class AutoPaymentService
{
    public const GATEWAY_METHOD_SETTING = 'mhpay_deposit_method_id';

    /**
     * Documented payout statuses: PENDING_REVIEW -> PENDING -> CLAIMED -> COMPLETED, or PENDING_REVIEW -> REJECTED
     * (CLAIMED can go back to PENDING). Only COMPLETED and REJECTED are final. Anything undocumented stays
     * pending and is logged (and goes to needs_review after 7 days via the reconcile job).
     */
    public const WITHDRAW_SUCCESS_STATUSES = ['COMPLETED'];
    public const WITHDRAW_FAILED_STATUSES = ['REJECTED'];
    public const WITHDRAW_OPEN_STATUSES = ['PENDING_REVIEW', 'PENDING', 'CLAIMED', 'RETURNED'];

    /**
     * Status shown to the player on /withdraw for a gateway payout:
     *   PENDING_REVIEW => REVIEW, PENDING / returned => PENDING, CLAIMED => RECEIVE,
     *   COMPLETED => COMPLETED, REJECTED (or refunded locally) => REJECTED.
     */
    public static function playerPayoutStatus(GatewayTransaction $tx): string
    {
        if ($tx->status === GatewayTransaction::STATUS_SUCCESS) {
            return 'COMPLETED';
        }
        if ($tx->status === GatewayTransaction::STATUS_FAILED) {
            return 'REJECTED';
        }

        return match (strtoupper((string) $tx->gateway_status)) {
            'PENDING_REVIEW' => 'REVIEW',
            'CLAIMED' => 'RECEIVE',
            default => 'PENDING', // PENDING, RETURNED, or not yet accepted by the gateway
        };
    }

    /** 409 codes where the payout may already exist under our reference => a human must check. */
    public const WITHDRAW_409_REVIEW_CODES = ['DUPLICATE_REFERENCE', 'IDEMPOTENCY_CONFLICT'];

    /** Max automatic re-submissions (same idempotencyKey) when the gateway could not be reached. */
    public const MAX_SUBMIT_ATTEMPTS = 5;

    public function __construct(private MhPayClient $client)
    {
    }

    /* ======================================================================
     * DEPOSITS
     * ==================================================================== */

    /**
     * Deposit gateways from GET /payment/gateways (10s short burst cache, resilient stale fallback on error).
     *
     * @return array<int, array{id: string, name: string, code: string, category: string, type: string, icon_url: ?string}>
     */
    public function depositGateways(bool $fresh = false): array
    {
        $cacheKey = 'mhpay_deposit_gateways';
        $fallbackKey = 'mhpay_deposit_gateways_last_ok';
        if (!$fresh && ($cached = Cache::get($cacheKey)) !== null) {
            return $cached;
        }

        $res = $this->client->paymentGateways();
        if (!$res['ok']) {
            $fallback = Cache::get($fallbackKey);
            return is_array($fallback) ? $fallback : [];
        }

        $rawList = $res['data'];
        if (isset($rawList['gateways']) && is_array($rawList['gateways'])) {
            $rawList = $rawList['gateways'];
        } elseif (!array_is_list($rawList)) {
            $rawList = [];
        }

        $gateways = [];
        foreach ($rawList as $g) {
            if (!is_array($g)) {
                continue;
            }
            $id = trim((string) ($g['id'] ?? ''));
            $code = trim((string) ($g['code'] ?? ''));
            $name = trim((string) ($g['name'] ?? $code));
            if ($name === '' || ($id === '' && $code === '')) {
                continue;
            }

            $type = trim((string) ($g['type'] ?? 'Personal')) ?: 'Personal';
            $gateways[] = [
                'id' => $id !== '' ? $id : ($code . ':' . strtolower($type)),
                'name' => $name,
                'code' => $code !== '' ? $code : $name,
                'category' => trim((string) ($g['category'] ?? 'MFS')) ?: 'MFS',
                'type' => $type,
                'icon_url' => $this->safeLogoUrl($g['icon_url'] ?? $g['iconUrl'] ?? $g['logoUrl'] ?? $g['logo_url'] ?? null),
            ];
        }

        Cache::put($cacheKey, $gateways, now()->addSeconds(10));
        Cache::put($fallbackKey, $gateways, now()->addMinutes(10));
        return $gateways;
    }

    /**
     * Unique payment types extracted dynamically from gateways (preserving API order).
     *
     * @param array<int, array<string, mixed>> $gateways
     * @return array<int, string>
     */
    public function depositPaymentTypes(array $gateways): array
    {
        $seen = [];
        $types = [];
        foreach ($gateways as $g) {
            $type = trim((string) ($g['type'] ?? ''));
            if ($type === '') {
                continue;
            }
            $key = strtolower($type);
            if (!isset($seen[$key])) {
                $seen[$key] = true;
                $types[] = $type;
            }
        }
        return $types;
    }

    private function resolveSelectedGateway(?string $gatewayId, ?string $gatewayCode, ?string $paymentType): array
    {
        $gateways = $this->depositGateways(true);
        if (empty($gateways)) {
            throw new \DomainException(PlayerLang::pick('এই মুহূর্তে কোনো পেমেন্ট গেটওয়ে উপলব্ধ নেই। কিছুক্ষণ পর আবার চেষ্টা করুন।', 'No payment gateways are available right now. Please try again shortly.'));
        }

        $gatewayId = $gatewayId !== null ? trim($gatewayId) : '';
        $gatewayCode = $gatewayCode !== null ? trim($gatewayCode) : '';
        $paymentType = $paymentType !== null ? trim($paymentType) : '';

        foreach ($gateways as $g) {
            if ($gatewayId !== '' && hash_equals($g['id'], $gatewayId)) {
                if ($paymentType !== '' && strcasecmp($g['type'], $paymentType) !== 0) {
                    continue;
                }
                return $g;
            }
        }

        if ($gatewayCode !== '') {
            foreach ($gateways as $g) {
                $codeMatch = strcasecmp($g['code'], $gatewayCode) === 0 || strcasecmp($g['name'], $gatewayCode) === 0;
                $typeMatch = $paymentType === '' || strcasecmp($g['type'], $paymentType) === 0;
                if ($codeMatch && $typeMatch) {
                    return $g;
                }
            }
        }

        throw new \DomainException(PlayerLang::pick('নির্বাচিত পেমেন্ট গেটওয়েটি পাওয়া যায়নি বা বর্তমানে সক্রিয় নয়।', 'The selected payment gateway is invalid or not currently active.'));
    }

    /**
     * Create a checkout session (or reuse an already-pending invoice for the same gateway & amount).
     * Returns the pending GatewayTransaction (with checkout_url / payment_url).
     * @throws \DomainException with a user-facing message
     */
    public function createDeposit(
        Player $player,
        float $amount,
        ?string $gatewayId = null,
        ?string $gatewayCode = null,
        ?string $paymentType = null
    ): GatewayTransaction {
        $amount = round($amount, 2);
        if ($amount < MhPayConfig::depositMin() || $amount > MhPayConfig::depositMax()) {
            throw new \DomainException(PlayerLang::pick('পরিমাণ ৳' . MhPayConfig::depositMin() . ' থেকে ৳' . MhPayConfig::depositMax() . '-এর মধ্যে হতে হবে।', 'Amount must be between ৳' . MhPayConfig::depositMin() . ' and ৳' . MhPayConfig::depositMax() . '.'));
        }

        $selectedGateway = null;
        if ($gatewayId !== null || $gatewayCode !== null || $paymentType !== null) {
            $selectedGateway = $this->resolveSelectedGateway($gatewayId, $gatewayCode, $paymentType);

            // Pending Invoice Reopen: do not create a duplicate invoice for the same pending payment
            $existing = GatewayTransaction::where('player_id', $player->id)
                ->where('type', GatewayTransaction::TYPE_DEPOSIT)
                ->where('status', GatewayTransaction::STATUS_PENDING)
                ->where('amount', $amount)
                ->where('method_code', $selectedGateway['code'])
                ->where('payment_type', $selectedGateway['type'])
                ->whereNotNull('tracking_uuid')
                ->where(fn ($q) => $q->whereNull('expires_at')->orWhere('expires_at', '>', now()))
                ->latest('id')
                ->first();

            if ($existing) {
                $verifiedExisting = $this->syncDeposit($existing, 'reopen_check');
                if ($verifiedExisting->status === GatewayTransaction::STATUS_PENDING && $verifiedExisting->canReopen()) {
                    return $verifiedExisting;
                }
            }
        }

        $openSessions = GatewayTransaction::where('player_id', $player->id)
            ->where('type', GatewayTransaction::TYPE_DEPOSIT)
            ->whereIn('status', [GatewayTransaction::STATUS_INITIATING, GatewayTransaction::STATUS_PENDING])
            ->where('created_at', '>=', now()->subMinutes(30))
            ->count();
        if ($openSessions >= 5) {
            throw new \DomainException(PlayerLang::pick('আপনার অনেকগুলো পেমেন্ট সেশন চলমান আছে। কিছুক্ষণ পর চেষ্টা করুন।', 'Too many open payment sessions. Please try again shortly.'));
        }

        $tx = GatewayTransaction::create([
            'type' => GatewayTransaction::TYPE_DEPOSIT,
            'player_id' => $player->id,
            'reference' => $this->newReference('LKD'),
            'gateway_id' => $selectedGateway['id'] ?? null,
            'method_code' => $selectedGateway['code'] ?? null,
            'method_name' => $selectedGateway['name'] ?? null,
            'payment_type' => $selectedGateway['type'] ?? null,
            'amount' => $amount,
            'currency' => MhPayConfig::currency(),
            'status' => GatewayTransaction::STATUS_INITIATING,
        ]);

        $appUrl = rtrim((string) config('app.url'), '/');
        $returnUrl = $appUrl . '/deposit?mhpay_ref=' . urlencode($tx->reference);
        $payload = [
            'amount' => $amount,
            'externalOrderId' => $tx->reference,
            'description' => 'Wallet deposit ' . $tx->reference,
            // Both return to the deposit page, which only triggers a server-side verify (query params are never trusted)
            'redirectUrl' => $returnUrl,
            'cancelUrl' => $returnUrl,
            'callbackUrl' => $this->webhookUrl(),
            'expiryMinutes' => MhPayConfig::expiryMinutes(),
        ];
        if (!empty($player->username)) {
            $payload['customerName'] = (string) $player->username;
        }
        if (!empty($player->phone)) {
            $payload['customerPhone'] = (string) $player->phone;
        }

        $res = $this->client->createPayment($payload);
        $data = $res['data'];
        $checkoutUrl = (string) ($data['checkoutUrl'] ?? '');
        $trackingUuid = (string) ($data['trackingUuid'] ?? '');

        if (!$res['ok'] || $trackingUuid === '' || !$this->isHttpsUrl($checkoutUrl)) {
            $tx->status = GatewayTransaction::STATUS_FAILED;
            $tx->last_error = ($res['error_code'] ? $res['error_code'] . ': ' : '') . ($res['message'] ?? 'Invalid gateway response');
            $tx->pushMeta('create_failed', ['http' => $res['http'], 'error_code' => $res['error_code']]);
            $tx->save();
            throw new \DomainException(PlayerLang::pick('পেমেন্ট গেটওয়ে এই মুহূর্তে সাড়া দিচ্ছে না। কিছুক্ষণ পর আবার চেষ্টা করুন।', 'The payment gateway is not responding right now. Please try again shortly.'));
        }

        $tx->tracking_uuid = $trackingUuid;
        $tx->checkout_url = $checkoutUrl;
        $tx->gateway_status = strtoupper((string) ($data['status'] ?? 'PENDING'));
        $tx->expires_at = $this->parseTime($data['expiresAt'] ?? null) ?? now()->addMinutes(MhPayConfig::expiryMinutes());
        $tx->status = GatewayTransaction::STATUS_PENDING;
        $tx->pushMeta('created', [
            'id' => $data['id'] ?? null,
            'branchId' => $data['branch']['id'] ?? null,
            'gateway_code' => $selectedGateway['code'] ?? null,
            'payment_type' => $selectedGateway['type'] ?? null,
        ]);

        if ($selectedGateway !== null) {
            $sgRes = $this->client->selectGateway(
                $checkoutUrl,
                $trackingUuid,
                $selectedGateway['code'],
                $selectedGateway['type']
            );
            $sgData = $sgRes['data'];
            $paymentUrl = $this->extractPaymentUrl($sgData, $sgRes['body']);
            if ($paymentUrl !== null) {
                $tx->payment_url = $paymentUrl;
            }
            $tx->pushMeta('gateway_selected', [
                'ok' => $sgRes['ok'],
                'http' => $sgRes['http'],
                'gateway_code' => $selectedGateway['code'],
                'channel_type' => strtolower($selectedGateway['type']),
                'has_payment_url' => $paymentUrl !== null,
            ]);
            if (!$sgRes['ok']) {
                Log::warning("MHPay select-gateway failed for {$tx->reference}: " . ($sgRes['message'] ?? 'unknown error'));
            }
        }

        $tx->save();

        ActivityLog::log('Auto Deposit Initiated', "Player {$player->username} started gateway deposit {$tx->reference} of ৳{$amount}.", 'player', $player->id, $player->username, request()?->ip());

        return $tx;
    }

    /**
     * Verify an existing invoice on the backend before allowing a player to reopen its payment page.
     * @throws \DomainException with a user-facing message
     */
    public function reopenDeposit(GatewayTransaction $tx): GatewayTransaction
    {
        if ($tx->type !== GatewayTransaction::TYPE_DEPOSIT || empty($tx->tracking_uuid)) {
            throw new \DomainException(PlayerLang::pick('ইনভয়েসটি পুনরায় খোলা যাচ্ছে না।', 'This invoice cannot be reopened.'));
        }

        $tx = $this->syncDeposit($tx, 'reopen');

        if ($tx->status === GatewayTransaction::STATUS_SUCCESS) {
            throw new \DomainException(PlayerLang::pick('এই ডিপোজিটটি ইতিমধ্যেই সফলভাবে সম্পন্ন হয়েছে।', 'This deposit has already been completed.'));
        }
        if ($tx->status === GatewayTransaction::STATUS_MANUAL_PENDING) {
            throw new \DomainException(PlayerLang::pick('এই পেমেন্টটি ইতিমধ্যেই জমা দেওয়া হয়েছে এবং ম্যানুয়াল যাচাইয়ের জন্য অপেক্ষমাণ আছে।', 'This payment is already submitted and awaiting manual verification.'));
        }
        if ($tx->status !== GatewayTransaction::STATUS_PENDING) {
            throw new \DomainException(PlayerLang::pick('এই ইনভয়েসটি আর পেন্ডিং অবস্থায় নেই।', 'This invoice is no longer pending and cannot be reopened.'));
        }

        $url = $tx->effectiveCheckoutUrl();
        if (!$url || !$this->isHttpsUrl($url)) {
            throw new \DomainException(PlayerLang::pick('পেমেন্ট লিঙ্কটি পাওয়া যায়নি।', 'Payment URL is unavailable for this invoice.'));
        }

        $tx->pushMeta('reopened', ['at' => now()->toIso8601String()]);
        $tx->save();

        return $tx;
    }

    /**
     * Ask the gateway for the authoritative status and apply it. Idempotent.
     */
    public function syncDeposit(GatewayTransaction $tx, string $trigger = 'manual'): GatewayTransaction
    {
        if ($tx->type !== GatewayTransaction::TYPE_DEPOSIT || $tx->isTerminal() || empty($tx->tracking_uuid)) {
            return $tx;
        }

        $res = $this->client->verifyPayment($tx->tracking_uuid);

        $tx->attempts = (int) $tx->attempts + 1;
        $tx->last_checked_at = now();

        if (!$res['ok']) {
            $tx->last_error = ($res['error_code'] ? $res['error_code'] . ': ' : '') . ($res['message'] ?? 'verify failed');
            $tx->save();

            // The gateway no longer knows a session that expired more than a day ago: nothing can be paid into it.
            // Never for manual_pending: a submitted payment can still be approved later and must stay reconcilable.
            if (($res['error_code'] ?? null) === 'SESSION_NOT_FOUND' && $tx->status === GatewayTransaction::STATUS_PENDING
                && $tx->expires_at && $tx->expires_at->lt(now()->subDay())) {
                return $this->closeDeposit($tx->id, GatewayTransaction::STATUS_EXPIRED, 'SESSION_NOT_FOUND');
            }
            return $tx;
        }

        $data = $res['data'];
        $rawStatus = $data['status'] ?? '';
        $status = is_int($rawStatus) ? (string) $rawStatus : strtoupper(trim((string) $rawStatus));
        $tx->gateway_status = $status !== '' ? $status : $tx->gateway_status;

        // The response must describe exactly this session
        $uuidOk = !isset($data['trackingUuid']) || hash_equals((string) $tx->tracking_uuid, (string) $data['trackingUuid']);
        $refOk = !isset($data['externalOrderId']) || hash_equals((string) $tx->reference, (string) $data['externalOrderId']);
        if (!$uuidOk || !$refOk) {
            $tx->save();
            Log::warning("MHPay deposit {$tx->reference}: verify response mismatch.");
            // Flag under the row lock so a concurrent credit is never overwritten
            return DB::transaction(function () use ($tx, $trigger) {
                $locked = GatewayTransaction::whereKey($tx->id)->lockForUpdate()->firstOrFail();
                if ($locked->isTerminal()) {
                    return $locked;
                }
                $locked->status = GatewayTransaction::STATUS_NEEDS_REVIEW;
                $locked->last_error = 'Verify response does not match this session (trackingUuid/externalOrderId).';
                $locked->pushMeta('verify_mismatch', ['trigger' => $trigger]);
                $locked->save();
                return $locked;
            });
        }

        // data.status is authoritative; SUCCESS/APPROVED/COMPLETED means verified and settled
        if (in_array($status, ['SUCCESS', 'APPROVED', 'COMPLETED'], true)) {
            if (array_key_exists('isCompleted', $data) && $data['isCompleted'] !== true) {
                $tx->pushMeta('verify_success_not_completed', ['trigger' => $trigger]);
                $tx->save();
                return $tx; // inconsistent response: wait for the next check
            }
            $tx->save();
            return $this->creditDeposit($tx->id, $data, $trigger);
        }

        if (in_array($status, ['CANCEL', 'CANCELLED', 'CANCELED', 'REJECT', 'REJECTED'], true)) {
            return $this->closeDeposit($tx->id, GatewayTransaction::STATUS_CANCELLED, $status);
        }

        if (in_array($status, ['EXPIRE', 'EXPIRED'], true)) {
            return $this->closeDeposit($tx->id, GatewayTransaction::STATUS_EXPIRED, $status);
        }

        if ($rawStatus === 0 || $rawStatus === '0' || in_array($status, ['MANUAL_PENDING', 'MANUAL PENDING'], true)) {
            $tx->save();
            return $this->markManualPending($tx->id, (string) $rawStatus, $data, $trigger);
        }

        // PENDING (keeps existing pending or manual_pending status untouched): keep waiting
        $tx->save();
        return $tx;
    }

    /**
     * Process an authenticated deposit webhook event (supports existing events + Manual Pending + Approve/Cancel).
     */
    public function processDepositWebhook(
        GatewayTransaction $tx,
        string $event,
        array $payload,
        ?string $deliveryId = null,
        ?string $ip = null
    ): GatewayTransaction {
        $data = is_array($payload['data'] ?? null) ? $payload['data'] : $payload;
        $rawStatus = $data['status'] ?? ($payload['status'] ?? null);
        $statusStr = is_int($rawStatus) ? (string) $rawStatus : strtoupper(trim((string) $rawStatus));
        $eventLower = strtolower(trim($event));
        $deliveryId = $deliveryId !== null && trim($deliveryId) !== '' ? trim($deliveryId) : null;

        $kind = $this->classifyDepositWebhook($eventLower, $rawStatus, $statusStr);

        $outcome = DB::transaction(function () use ($tx, $event, $data, $payload, $rawStatus, $statusStr, $deliveryId, $ip, $kind) {
            /** @var GatewayTransaction $locked */
            $locked = GatewayTransaction::whereKey($tx->id)->lockForUpdate()->firstOrFail();
            $previousStatus = $locked->status;

            $isDuplicateDelivery = $deliveryId !== null && GatewayWebhookEvent::where('gateway_transaction_id', $locked->id)
                ->where('delivery_id', $deliveryId)
                ->exists();

            $locked->webhook_events_count = (int) $locked->webhook_events_count + 1;
            $locked->last_webhook_event = mb_substr($event !== '' ? $event : ('status:' . ($statusStr ?: 'unknown')), 0, 80);
            $locked->last_webhook_at = now();

            // Never mutate or re-credit terminal transactions (Success, Cancelled, Expired, Failed)
            if ($locked->isTerminal() || $locked->status === GatewayTransaction::STATUS_NEEDS_REVIEW) {
                $locked->pushMeta('webhook_ignored_terminal', [
                    'event' => $event,
                    'status' => $locked->status,
                    'incoming_status' => $rawStatus,
                ]);
                $locked->save();

                $wh = GatewayWebhookEvent::create([
                    'gateway_transaction_id' => $locked->id,
                    'delivery_id' => $deliveryId,
                    'event' => mb_substr($event !== '' ? $event : 'unknown', 0, 80),
                    'incoming_status' => $rawStatus !== null ? mb_substr((string) $rawStatus, 0, 50) : null,
                    'previous_status' => $previousStatus,
                    'resulting_status' => $locked->status,
                    'is_duplicate' => true,
                    'payload' => $this->sanitizeWebhookPayload($payload),
                    'ip_address' => $ip,
                    'processed_at' => now(),
                ]);

                return ['tx' => $locked, 'wh' => $wh, 'sync_needed' => false];
            }

            // Verify externalOrderId if provided in webhook data
            if (isset($data['externalOrderId']) && !hash_equals((string) $locked->reference, (string) $data['externalOrderId'])) {
                $locked->status = GatewayTransaction::STATUS_NEEDS_REVIEW;
                $locked->last_error = 'Webhook externalOrderId does not match this invoice.';
                $locked->pushMeta('webhook_ref_mismatch', ['event' => $event]);
                $locked->save();

                $wh = GatewayWebhookEvent::create([
                    'gateway_transaction_id' => $locked->id,
                    'delivery_id' => $deliveryId,
                    'event' => mb_substr($event !== '' ? $event : 'unknown', 0, 80),
                    'incoming_status' => $rawStatus !== null ? mb_substr((string) $rawStatus, 0, 50) : null,
                    'previous_status' => $previousStatus,
                    'resulting_status' => $locked->status,
                    'is_duplicate' => $isDuplicateDelivery,
                    'payload' => $this->sanitizeWebhookPayload($payload),
                    'ip_address' => $ip,
                    'processed_at' => now(),
                ]);

                return ['tx' => $locked, 'wh' => $wh, 'sync_needed' => false];
            }

            // Every other event (pending / manual pending / approve / cancel / expire) only triggers a
            // verification below: the webhook body never changes the local state by itself (audit C-1b).
            $locked->save();

            $wh = GatewayWebhookEvent::create([
                'gateway_transaction_id' => $locked->id,
                'delivery_id' => $deliveryId,
                'event' => mb_substr($event !== '' ? $event : ('status:' . ($statusStr ?: 'unknown')), 0, 80),
                'incoming_status' => $rawStatus !== null ? mb_substr((string) $rawStatus, 0, 50) : null,
                'previous_status' => $previousStatus,
                'resulting_status' => $locked->status,
                'is_duplicate' => $isDuplicateDelivery,
                'payload' => $this->sanitizeWebhookPayload($payload),
                'ip_address' => $ip,
                'processed_at' => now(),
            ]);

            return ['tx' => $locked, 'wh' => $wh, 'sync_needed' => true];
        });

        /** @var GatewayTransaction $current */
        $current = $outcome['tx'];
        /** @var GatewayWebhookEvent $wh */
        $wh = $outcome['wh'];

        if (!$outcome['sync_needed']) {
            return $current;
        }

        // Always verify with the gateway API: only data.status from GET /payment/verify changes the state.
        // (A cancel webhook no longer closes a manual-pending invoice on its own: CANCELLED is terminal, so a
        // later gateway approval would never be credited. The verify API / reconcile job decides instead.)
        $trigger = 'webhook:' . mb_substr($event !== '' ? $event : ($kind . ':' . $statusStr), 0, 40);
        $current = $this->syncDeposit($current, $trigger);

        $wh->resulting_status = $current->status;
        $wh->save();

        return $current;
    }

    /** Record webhook telemetry for payout webhooks without altering existing withdraw sync behaviour. */
    public function recordWithdrawWebhook(
        GatewayTransaction $tx,
        string $event,
        array $payload,
        ?string $deliveryId = null,
        ?string $ip = null
    ): GatewayTransaction {
        $data = is_array($payload['data'] ?? null) ? $payload['data'] : $payload;
        $rawStatus = $data['status'] ?? ($payload['status'] ?? null);
        $deliveryId = $deliveryId !== null && trim($deliveryId) !== '' ? trim($deliveryId) : null;

        $wh = DB::transaction(function () use ($tx, $event, $payload, $rawStatus, $deliveryId, $ip) {
            $locked = GatewayTransaction::whereKey($tx->id)->lockForUpdate()->firstOrFail();
            $isDup = $deliveryId !== null && GatewayWebhookEvent::where('gateway_transaction_id', $locked->id)
                ->where('delivery_id', $deliveryId)
                ->exists();

            $locked->webhook_events_count = (int) $locked->webhook_events_count + 1;
            $locked->last_webhook_event = mb_substr($event !== '' ? $event : 'withdraw', 0, 80);
            $locked->last_webhook_at = now();
            $locked->save();

            return GatewayWebhookEvent::create([
                'gateway_transaction_id' => $locked->id,
                'delivery_id' => $deliveryId,
                'event' => mb_substr($event !== '' ? $event : 'withdraw', 0, 80),
                'incoming_status' => $rawStatus !== null ? mb_substr((string) $rawStatus, 0, 50) : null,
                'previous_status' => $locked->status,
                'resulting_status' => $locked->status,
                'is_duplicate' => $isDup,
                'payload' => $this->sanitizeWebhookPayload($payload),
                'ip_address' => $ip,
                'processed_at' => now(),
            ]);
        });

        $updated = $this->syncWithdraw($tx, 'webhook:' . mb_substr($event, 0, 40));
        $wh->resulting_status = $updated->status;
        $wh->save();

        return $updated;
    }

    private function classifyDepositWebhook(string $eventLower, mixed $rawStatus, string $statusStr): string
    {
        if (
            ($rawStatus === 0 || $rawStatus === '0' || in_array($statusStr, ['PENDING', 'MANUAL_PENDING', 'MANUAL PENDING'], true)
                || in_array($eventLower, ['payment.pending', 'payment.manual_pending', 'deposit.pending', 'deposit.manual_pending'], true))
            && !str_ends_with($eventLower, '.created')
        ) {
            return 'manual_pending';
        }

        if (
            in_array($eventLower, ['payment.success', 'payment.approved', 'payment.approve', 'deposit.success', 'deposit.approved', 'approve'], true)
            || in_array($statusStr, ['SUCCESS', 'APPROVE', 'APPROVED', 'COMPLETED'], true)
        ) {
            return 'approve';
        }

        if (
            in_array($eventLower, ['payment.cancel', 'payment.cancelled', 'payment.canceled', 'payment.reject', 'payment.rejected', 'deposit.cancel', 'deposit.cancelled', 'cancel'], true)
            || in_array($statusStr, ['CANCEL', 'CANCELLED', 'CANCELED', 'REJECT', 'REJECTED'], true)
        ) {
            return 'cancel';
        }

        if (
            in_array($eventLower, ['payment.expire', 'payment.expired', 'deposit.expire', 'deposit.expired', 'expire'], true)
            || in_array($statusStr, ['EXPIRE', 'EXPIRED'], true)
        ) {
            return 'expire';
        }

        return 'other';
    }

    private function markManualPending(int $txId, string $gatewayStatus, array $data, string $trigger): GatewayTransaction
    {
        return DB::transaction(function () use ($txId, $gatewayStatus, $data, $trigger) {
            /** @var GatewayTransaction $tx */
            $tx = GatewayTransaction::whereKey($txId)->lockForUpdate()->firstOrFail();
            if ($tx->isTerminal() || $tx->status === GatewayTransaction::STATUS_NEEDS_REVIEW) {
                return $tx;
            }
            if ($tx->status === GatewayTransaction::STATUS_PENDING) {
                $tx->status = GatewayTransaction::STATUS_MANUAL_PENDING;
                $tx->gateway_status = $gatewayStatus !== '' ? $gatewayStatus : '0';
                $tx->manual_pending_at = $tx->manual_pending_at ?? now();
                $trx = is_array($data['transaction'] ?? null) ? $data['transaction'] : [];
                if (empty($tx->customer_trx_id) && !empty($trx['customerTrxId'])) {
                    $tx->customer_trx_id = (string) $trx['customerTrxId'];
                }
                if (empty($tx->gateway_transaction_id) && !empty($trx['trxId'])) {
                    $tx->gateway_transaction_id = (string) $trx['trxId'];
                }
                if (empty($tx->method_name) && !empty($trx['gatewayCode'])) {
                    $tx->method_name = (string) $trx['gatewayCode'];
                }
                $tx->pushMeta('manual_pending', ['trigger' => $trigger, 'gateway_status' => $gatewayStatus]);
                $tx->save();
            }
            return $tx;
        });
    }

    private function extractPaymentUrl(array $data, array $body): ?string
    {
        $candidates = [
            $data['paymentUrl'] ?? null,
            $data['payment_url'] ?? null,
            $data['redirectUrl'] ?? null,
            $data['redirect_url'] ?? null,
            $data['checkoutUrl'] ?? null,
            $data['checkout_url'] ?? null,
            $data['url'] ?? null,
            $data['session']['paymentUrl'] ?? null,
            $data['session']['checkoutUrl'] ?? null,
            $body['paymentUrl'] ?? null,
            $body['redirectUrl'] ?? null,
            $body['checkoutUrl'] ?? null,
        ];

        foreach ($candidates as $candidate) {
            if (is_string($candidate) && $this->isHttpsUrl(trim($candidate))) {
                return trim($candidate);
            }
        }

        return null;
    }

    private function sanitizeWebhookPayload(array $payload): array
    {
        $json = json_encode($payload, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
        if ($json !== false && strlen($json) > 8000) {
            return ['truncated' => true, 'event' => $payload['event'] ?? null, 'id' => $payload['id'] ?? null];
        }
        return $payload;
    }

    private function creditDeposit(int $txId, array $data, string $trigger): GatewayTransaction
    {
        return DB::transaction(function () use ($txId, $data, $trigger) {
            /** @var GatewayTransaction $tx */
            $tx = GatewayTransaction::whereKey($txId)->lockForUpdate()->firstOrFail();
            if ($tx->isTerminal() || $tx->status === GatewayTransaction::STATUS_NEEDS_REVIEW) {
                return $tx; // already processed (webhook + reconcile race)
            }

            // `transaction` is informational only (null until the customer submits a payment)
            $trx = is_array($data['transaction'] ?? null) ? $data['transaction'] : [];
            // amount may be a numeric string on PostgreSQL deployments (e.g. "500.00")
            $verifiedAmount = isset($data['amount']) && is_numeric($data['amount']) ? round((float) $data['amount'], 2) : null;
            $currency = strtoupper((string) ($data['currency'] ?? $tx->currency));
            $expected = round((float) $tx->amount, 2);
            $gatewayName = isset($trx['gatewayCode']) ? (string) $trx['gatewayCode'] : null;

            $amountOk = $verifiedAmount !== null && abs($verifiedAmount - $expected) < 0.01;
            if (!$amountOk || $currency !== strtoupper((string) $tx->currency)) {
                $tx->status = GatewayTransaction::STATUS_NEEDS_REVIEW;
                $tx->paid_amount = $verifiedAmount;
                $tx->last_error = "Amount/currency mismatch: expected {$expected} {$tx->currency}, gateway reported {$verifiedAmount} {$currency}.";
                $tx->pushMeta('amount_mismatch', ['trigger' => $trigger]);
                $tx->save();
                Log::warning("MHPay deposit {$tx->reference}: amount/currency mismatch, NOT credited.");
                return $tx;
            }

            $player = Player::whereKey($tx->player_id)->lockForUpdate()->first();
            if (!$player) {
                $tx->status = GatewayTransaction::STATUS_NEEDS_REVIEW;
                $tx->last_error = 'Player account not found.';
                $tx->save();
                return $tx;
            }

            $method = $this->gatewayDepositMethod();

            // Same bonus & turnover rules as a manually approved deposit (AdminController::updateDepositStatus)
            $globalBonus = (float) Setting::get('deposit_bonus_percentage', 0);
            $turnoverMultiplier = (float) Setting::get('deposit_turnover_multiplier', 1.0);
            $bonusPct = (isset($method->bonus_percentage) && (float) $method->bonus_percentage > 0) ? (float) $method->bonus_percentage : $globalBonus;
            $bonusAmount = $bonusPct > 0 ? round(($expected * $bonusPct) / 100, 2) : 0.00;
            $turnoverAdd = round($expected * max(1.0, $turnoverMultiplier), 2);
            $totalCredit = round($expected + $bonusAmount, 2);

            $player->balance = round((float) $player->balance + $totalCredit, 2);
            $player->total_deposited = round((float) ($player->total_deposited ?? 0) + $expected, 2);
            $player->addNonWithdrawableFunds($totalCredit);
            $player->save();

            // Mirror into deposit_requests so history, reports and totals keep working unchanged.
            // transaction_id is unique per session => a second credit is impossible at DB level too.
            $deposit = DepositRequest::create([
                'user_id' => $player->id,
                'player_id' => $player->id,
                'deposit_method_id' => $method->id,
                'source' => DepositRequest::SOURCE_ADMIN,
                'amount' => $expected,
                'charge_amount' => 0,
                'payable_amount' => $expected,
                'bonus_percentage' => $bonusPct,
                'bonus_amount' => $bonusAmount,
                'bonus_applied' => $bonusAmount > 0,
                'turnover_required' => $turnoverAdd,
                'sender_number' => $player->phone,
                'receiver_number' => 'MHPay',
                'transaction_id' => 'MHPAY-' . $tx->tracking_uuid,
                'reference_number' => $trx['customerTrxId'] ?? $tx->reference,
                'status' => 'approved',
                'admin_note' => 'Automatic gateway deposit ' . $tx->reference . ' (' . ($gatewayName ?? 'MHPay') . '), verified via API.',
            ]);

            Transaction::create([
                'user_id' => $player->id,
                'player_id' => $player->id,
                'type' => 'deposit',
                'amount' => $totalCredit,
                'balance_after' => $player->balance,
                'description' => 'Auto Deposit (' . ($gatewayName ?? 'MHPay') . ')' . ($bonusAmount > 0 ? " (+Bonus: ৳{$bonusAmount})" : ''),
                'reference_id' => $deposit->transaction_id,
                'status' => 'completed',
            ]);

            $tx->status = GatewayTransaction::STATUS_SUCCESS;
            $tx->gateway_status = 'SUCCESS';
            $tx->paid_amount = $verifiedAmount;
            $tx->customer_trx_id = isset($trx['customerTrxId']) ? (string) $trx['customerTrxId'] : null;
            $tx->gateway_transaction_id = isset($trx['trxId']) ? (string) $trx['trxId'] : null;
            $tx->method_name = $gatewayName;
            $tx->deposit_request_id = $deposit->id;
            $tx->completed_at = now();
            $tx->last_error = null;
            $tx->pushMeta('credited', ['trigger' => $trigger, 'credit' => $totalCredit]);
            $tx->save();

            Notification::create([
                'user_id' => $player->id,
                'title' => 'Deposit Successful',
                'message' => "৳{$expected} deposit via " . ($gatewayName ?? 'gateway') . ' has been added to your balance.' . ($bonusAmount > 0 ? " Bonus ৳{$bonusAmount}." : ''),
                'type' => 'deposit',
            ]);

            ActivityLog::log('Auto Deposit Credited', "Gateway deposit {$tx->reference} credited ৳{$totalCredit} to {$player->username} (trigger: {$trigger}).", 'system', null, 'MHPay');

            return $tx;
        });
    }

    private function closeDeposit(int $txId, string $localStatus, string $gatewayStatus): GatewayTransaction
    {
        return DB::transaction(function () use ($txId, $localStatus, $gatewayStatus) {
            $tx = GatewayTransaction::whereKey($txId)->lockForUpdate()->firstOrFail();
            if (!$tx->isTerminal()) {
                $tx->status = $localStatus;
                $tx->gateway_status = $gatewayStatus;
                $tx->completed_at = now();
                $tx->save();
            }
            return $tx;
        });
    }

    /** Hidden (inactive) deposit method that gateway deposits are recorded under. */
    public function gatewayDepositMethod(): DepositMethod
    {
        $id = (int) Setting::get(self::GATEWAY_METHOD_SETTING, 0);
        $method = $id ? DepositMethod::find($id) : null;
        if (!$method) {
            $method = DepositMethod::create([
                'name' => 'MHPay Gateway (Automatic)',
                'account_number' => 'MHPAY-AUTO',
                'type' => 'Payment',
                'is_active' => false,
                'notes' => 'System method for automatic gateway deposits. Keep inactive: it is never offered as a manual method.',
            ]);
            Setting::set(self::GATEWAY_METHOD_SETTING, (string) $method->id);
        }
        return $method;
    }

    public static function gatewayDepositMethodId(): int
    {
        return (int) Setting::get(self::GATEWAY_METHOD_SETTING, 0);
    }

    /* ======================================================================
     * WITHDRAWALS
     * ==================================================================== */

    /** Payout methods from GET /payment/withdraw/methods (10s short burst cache, resilient stale fallback on error). */
    public function withdrawMethods(bool $fresh = false): array
    {
        $cacheKey = 'mhpay_withdraw_methods';
        $fallbackKey = 'mhpay_withdraw_methods_last_ok';
        if (!$fresh && ($cached = Cache::get($cacheKey)) !== null) {
            return $cached;
        }

        $res = $this->client->withdrawMethods();
        if (!$res['ok']) {
            $fallback = Cache::get($fallbackKey);
            return is_array($fallback) ? $fallback : [];
        }

        $methods = [];
        foreach ((array) ($res['data']['methods'] ?? []) as $m) {
            if (!is_array($m) || empty($m['code'])) {
                continue;
            }
            $fields = [];
            foreach ((array) ($m['requiredFields'] ?? []) as $f) {
                if (is_array($f) && !empty($f['key']) && preg_match('/^[A-Za-z0-9_]{1,50}$/', (string) $f['key'])) {
                    $fields[] = [
                        'key' => (string) $f['key'],
                        'label' => (string) ($f['label'] ?? $f['key']),
                        'type' => in_array(($f['type'] ?? 'text'), ['tel', 'text', 'number', 'email'], true) ? $f['type'] : 'text',
                        'required' => (bool) ($f['required'] ?? true),
                    ];
                }
            }
            $methods[] = [
                'code' => (string) $m['code'],
                'name' => (string) ($m['name'] ?? $m['code']),
                'description' => (string) ($m['description'] ?? ''),
                'logoUrl' => $this->safeLogoUrl($m['logoUrl'] ?? $m['logo_url'] ?? $m['logo'] ?? null),
                'minAmount' => (float) ($m['minAmount'] ?? 0),
                'maxAmount' => (float) ($m['maxAmount'] ?? 0),
                'currency' => (string) ($m['currency'] ?? MhPayConfig::currency()),
                'requiredFields' => $fields,
            ];
        }

        Cache::put($cacheKey, $methods, now()->addSeconds(10));
        Cache::put($fallbackKey, $methods, now()->addMinutes(10));
        return $methods;
    }

    /**
     * Validate, deduct the balance and submit the payout.
     * @throws \DomainException with a user-facing message
     */
    public function submitWithdraw(Player $player, string $methodCode, float $amount, array $accountDetails): GatewayTransaction
    {
        $amount = round($amount, 2);
        $method = collect($this->withdrawMethods(true))->firstWhere('code', $methodCode);
        if (!$method) {
            throw new \DomainException(PlayerLang::pick('নির্বাচিত উইথড্র মেথডটি পাওয়া যায়নি।', 'The selected withdrawal method is not available.'));
        }
        if ($amount <= 0 || ($method['minAmount'] > 0 && $amount < $method['minAmount']) || ($method['maxAmount'] > 0 && $amount > $method['maxAmount'])) {
            throw new \DomainException(PlayerLang::pick("পরিমাণ ৳{$method['minAmount']} থেকে ৳{$method['maxAmount']}-এর মধ্যে হতে হবে।", "Amount must be between ৳{$method['minAmount']} and ৳{$method['maxAmount']}."));
        }

        // Only the documented fields of this method are forwarded
        $details = [];
        foreach ($method['requiredFields'] as $field) {
            $value = trim((string) ($accountDetails[$field['key']] ?? ''));
            if ($value === '' && $field['required']) {
                throw new \DomainException(PlayerLang::pick("{$field['label']} আবশ্যক।", "{$field['label']} is required."));
            }
            if ($value === '') {
                continue;
            }
            if (mb_strlen($value) > 100) {
                throw new \DomainException(PlayerLang::pick("{$field['label']} অনেক বড়।", "{$field['label']} is too long."));
            }
            if ($field['type'] === 'tel') {
                $digits = preg_replace('/\D/', '', $value);
                if (strlen($digits) < 8 || strlen($digits) > 16) {
                    throw new \DomainException(PlayerLang::pick("{$field['label']}: অ্যাকাউন্ট নম্বরটি সঠিক নয়।", "{$field['label']}: invalid account number."));
                }
                $value = $digits;
            }
            $details[$field['key']] = $value;
        }

        $tx = DB::transaction(function () use ($player, $method, $amount, $details) {
            $locked = Player::whereKey($player->id)->lockForUpdate()->firstOrFail();
            $withdrawable = $locked->getWithdrawableBalance();
            if ($amount > $withdrawable) {
                throw new \DomainException(PlayerLang::pick('উইথড্র করার জন্য শুধুমাত্র বেটিং উইনিং ব্যালেন্স উত্তোলনযোগ্য। আপনার বর্তমান উত্তোলনযোগ্য ব্যালেন্স ৳' . number_format($withdrawable, 2) . '।', 'Only betting winnings can be withdrawn. Your current withdrawable balance is ৳' . number_format($withdrawable, 2) . '.'));
            }

            // Same deduction as the manual withdrawal (PlayerApiController::withdrawSubmit)
            $locked->balance = max(0, round((float) $locked->balance - $amount, 2));
            $locked->total_withdrawn = round((float) $locked->total_withdrawn + $amount, 2);
            $locked->deductBetWin($amount);
            $locked->non_withdrawable_balance = $locked->getNonWithdrawableBalance();
            $locked->save();

            $reference = $this->newReference('LKW');
            $accountNumber = $details['account_number'] ?? (string) (array_values($details)[0] ?? '');

            $withdrawal = WithdrawalRequest::create([
                'user_id' => $locked->id,
                'player_id' => $locked->id,
                'payment_method' => 'MHPay - ' . $method['name'],
                'account_number' => $accountNumber,
                'amount' => $amount,
                'charge' => 0,
                'net_amount' => $amount,
                'status' => 'pending',
                'admin_note' => "Automatic gateway payout {$reference}. Processed by the gateway; do not change manually.",
            ]);

            Transaction::create([
                'user_id' => $locked->id,
                'player_id' => $locked->id,
                'type' => 'withdrawal',
                'amount' => $amount,
                'balance_after' => $locked->balance,
                'description' => "Auto withdrawal via {$method['name']} to {$accountNumber}",
                'reference_id' => 'WD-' . $withdrawal->id,
                'status' => 'pending',
            ]);

            return GatewayTransaction::create([
                'type' => GatewayTransaction::TYPE_WITHDRAW,
                'player_id' => $locked->id,
                'reference' => $reference,
                'idempotency_key' => $reference,
                'method_code' => $method['code'],
                'method_name' => $method['name'],
                'amount' => $amount,
                'currency' => $method['currency'] ?: MhPayConfig::currency(),
                'status' => GatewayTransaction::STATUS_SUBMITTING,
                'account_details' => $details,
                'withdrawal_request_id' => $withdrawal->id,
            ]);
        });

        ActivityLog::log('Auto Withdrawal Requested', "Player {$player->username} requested gateway payout {$tx->reference} of ৳{$amount} via {$method['code']}.", 'player', $player->id, $player->username, request()?->ip());

        return $this->submitPayout($tx->id);
    }

    /** POST /payment/withdraw/create (re-sent with the same idempotencyKey when the outcome was unknown). */
    public function submitPayout(int $txId): GatewayTransaction
    {
        $lock = Cache::lock("mhpay_payout_submit_{$txId}", 30);
        if (!$lock->get()) {
            return GatewayTransaction::findOrFail($txId);
        }

        try {
            return $this->performSubmitPayout($txId);
        } finally {
            $lock->release();
        }
    }

    private function performSubmitPayout(int $txId): GatewayTransaction
    {
        $tx = GatewayTransaction::findOrFail($txId);
        if (!in_array($tx->status, [GatewayTransaction::STATUS_SUBMITTING, GatewayTransaction::STATUS_SUBMIT_UNKNOWN], true)) {
            return $tx;
        }

        $payload = [
            'methodCode' => $tx->method_code,
            'amount' => (float) $tx->amount,
            'referenceId' => $tx->reference,
            'idempotencyKey' => $tx->idempotency_key,
            'accountDetails' => (object) ($tx->account_details ?? []),
        ];
        // callbackUrl must be on the Branch domain, otherwise MHPAY rejects it (403 UNAUTHORIZED_CALLBACK_DOMAIN)
        if (MhPayConfig::isOnBranchDomain($this->webhookUrl())) {
            $payload['callbackUrl'] = $this->webhookUrl();
        }

        $res = $this->client->createWithdraw($payload);

        $tx->attempts = (int) $tx->attempts + 1;
        $tx->last_checked_at = now();
        $data = $res['data'];

        if ($res['ok'] && !empty($data['requestRef'])) {
            $tx->request_ref = (string) $data['requestRef'];
            $tx->gateway_status = strtoupper((string) ($data['status'] ?? 'PENDING'));
            $tx->total_deduction = isset($data['totalDeduction']) ? (float) $data['totalDeduction'] : null;
            $tx->status = GatewayTransaction::STATUS_PENDING;
            $tx->last_error = null;
            $tx->pushMeta('payout_created', ['http' => $res['http'], 'status' => $tx->gateway_status]);
            $tx->save();
            return $this->applyPayoutStatus($tx->id, $tx->gateway_status, 'create');
        }

        $http = $res['http'];
        $code = (string) ($res['error_code'] ?? '');
        $tx->last_error = trim($code . ': ' . ($res['message'] ?? ''), ': ');
        $tx->pushMeta('payout_create_failed', ['http' => $http, 'error_code' => $code]);

        // Never sent (gateway not configured / signing secret missing locally) => nothing was created => refund
        if (!empty($res['not_sent'])) {
            $tx->save();
            return $this->failPayout($tx->id, 'Payout not sent: ' . $tx->last_error, 'system');
        }

        if ($http === 409) {
            // DUPLICATE_REFERENCE / IDEMPOTENCY_CONFLICT: a payout with this reference may exist => human review.
            // Other 409s (CONCURRENT_BALANCE_CONFLICT, DUPLICATE_WITHDRAW_REQUEST, REPLAY_DETECTED) are documented
            // as "retry with the same idempotencyKey" => keep the deduction and re-submit (new request id each time).
            $tx->status = in_array($code, self::WITHDRAW_409_REVIEW_CODES, true) || $tx->attempts >= self::MAX_SUBMIT_ATTEMPTS
                ? GatewayTransaction::STATUS_NEEDS_REVIEW
                : GatewayTransaction::STATUS_SUBMIT_UNKNOWN;
            $tx->save();
            return $tx;
        }

        // Documented 4xx rejections (400/401/403/404/429) => the payout was not created => refund
        if ($http !== null && $http >= 400 && $http < 500 && !$res['network_error']) {
            $tx->save();
            return $this->failPayout($tx->id, 'Gateway rejected payout: ' . $tx->last_error, 'system');
        }

        // Timeout / network / 5xx: outcome unknown. Keep the money deducted and retry with the same idempotencyKey.
        $tx->status = $tx->attempts >= self::MAX_SUBMIT_ATTEMPTS ? GatewayTransaction::STATUS_NEEDS_REVIEW : GatewayTransaction::STATUS_SUBMIT_UNKNOWN;
        $tx->save();
        return $tx;
    }

    /** Poll GET /payment/withdraw/status/{requestRef} (or re-submit when the create outcome was unknown). */
    public function syncWithdraw(GatewayTransaction $tx, string $trigger = 'manual'): GatewayTransaction
    {
        if ($tx->type !== GatewayTransaction::TYPE_WITHDRAW || $tx->isTerminal()) {
            return $tx;
        }
        if (in_array($tx->status, [GatewayTransaction::STATUS_SUBMITTING, GatewayTransaction::STATUS_SUBMIT_UNKNOWN], true)) {
            return $this->submitPayout($tx->id);
        }
        if (empty($tx->request_ref)) {
            return $tx;
        }

        $res = $this->client->withdrawStatus($tx->request_ref);
        $tx->attempts = (int) $tx->attempts + 1;
        $tx->last_checked_at = now();
        if (!$res['ok']) {
            $tx->last_error = trim(($res['error_code'] ?? '') . ': ' . ($res['message'] ?? ''), ': ');
            $tx->save();
            return $tx;
        }

        $data = $res['data'];
        if (isset($data['requestRef']) && !hash_equals((string) $tx->request_ref, (string) $data['requestRef'])) {
            $tx->status = GatewayTransaction::STATUS_NEEDS_REVIEW;
            $tx->last_error = 'Status response does not match this payout.';
            $tx->save();
            return $tx;
        }
        $tx->save();

        return $this->applyPayoutStatus($tx->id, strtoupper((string) ($data['status'] ?? '')), $trigger);
    }

    private function applyPayoutStatus(int $txId, string $gatewayStatus, string $trigger): GatewayTransaction
    {
        if (in_array($gatewayStatus, self::WITHDRAW_SUCCESS_STATUSES, true)) {
            return $this->completePayout($txId, $trigger);
        }
        if (in_array($gatewayStatus, self::WITHDRAW_FAILED_STATUSES, true)) {
            return $this->failPayout($txId, "Gateway payout status {$gatewayStatus}", $trigger);
        }

        $tx = GatewayTransaction::findOrFail($txId);
        if ($gatewayStatus !== '' && !in_array($gatewayStatus, self::WITHDRAW_OPEN_STATUSES, true)) {
            Log::info("MHPay payout {$tx->reference}: undocumented status '{$gatewayStatus}', kept pending.");
        }
        if ($gatewayStatus !== '') {
            $tx->gateway_status = $gatewayStatus;
            $tx->save();
        }
        return $tx;
    }

    /** Mark the linked withdrawal approved (no balance change: it was deducted at request time). */
    public function completePayout(int $txId, string $actor): GatewayTransaction
    {
        return DB::transaction(function () use ($txId, $actor) {
            $tx = GatewayTransaction::whereKey($txId)->lockForUpdate()->firstOrFail();
            if ($tx->isTerminal()) {
                return $tx;
            }
            $withdrawal = WithdrawalRequest::whereKey($tx->withdrawal_request_id)->lockForUpdate()->first();
            if ($withdrawal && strtolower($withdrawal->status) === 'pending') {
                $withdrawal->status = 'approved';
                $withdrawal->save();
                Transaction::where('reference_id', 'WD-' . $withdrawal->id)->update(['status' => 'approved']);
            }

            $tx->status = GatewayTransaction::STATUS_SUCCESS;
            $tx->gateway_status = $tx->gateway_status ?: 'SUCCESS';
            $tx->completed_at = now();
            $tx->pushMeta('payout_completed', ['by' => $actor]);
            $tx->save();

            Notification::create([
                'user_id' => $tx->player_id,
                'title' => 'Withdrawal Successful',
                'message' => "Your withdrawal of ৳{$tx->amount} via {$tx->method_name} has been sent.",
                'type' => 'withdraw',
            ]);
            ActivityLog::log('Auto Withdrawal Completed', "Gateway payout {$tx->reference} completed (by {$actor}).", 'system', null, 'MHPay');

            return $tx;
        });
    }

    /** Refund the player (same rules as a manually rejected withdrawal) and close the payout. */
    public function failPayout(int $txId, string $reason, string $actor): GatewayTransaction
    {
        return DB::transaction(function () use ($txId, $reason, $actor) {
            $tx = GatewayTransaction::whereKey($txId)->lockForUpdate()->firstOrFail();
            if ($tx->isTerminal()) {
                return $tx;
            }

            $withdrawal = WithdrawalRequest::whereKey($tx->withdrawal_request_id)->lockForUpdate()->first();
            if ($withdrawal && strtolower($withdrawal->status) === 'pending') {
                $player = Player::whereKey($withdrawal->player_id ?? $withdrawal->user_id)->lockForUpdate()->first();
                if ($player) {
                    $player->balance = round((float) $player->balance + (float) $withdrawal->amount, 2);
                    $player->total_withdrawn = max(0, round((float) $player->total_withdrawn - (float) $withdrawal->amount, 2));
                    $player->restoreBetWin((float) $withdrawal->amount);
                    $player->non_withdrawable_balance = $player->getNonWithdrawableBalance();
                    $player->save();

                    Transaction::create([
                        'user_id' => $player->id,
                        'player_id' => $player->id,
                        'type' => 'refund',
                        'amount' => $withdrawal->amount,
                        'balance_after' => $player->balance,
                        'description' => "Withdrawal Refund (auto payout failed): {$withdrawal->payment_method}",
                        'reference_id' => 'REF-WD-' . $withdrawal->id,
                        'status' => 'completed',
                    ]);
                }

                $withdrawal->status = 'rejected';
                $withdrawal->admin_note = mb_substr("Automatic payout {$tx->reference} failed; amount refunded. " . $reason, 0, 500);
                $withdrawal->save();
                Transaction::where('reference_id', 'WD-' . $withdrawal->id)->update(['status' => 'rejected']);

                Notification::create([
                    'user_id' => $withdrawal->player_id ?? $withdrawal->user_id,
                    'title' => 'Withdrawal Failed',
                    'message' => "Your withdrawal of ৳{$withdrawal->amount} could not be processed and has been refunded to your balance.",
                    'type' => 'withdraw',
                ]);
            }

            $tx->status = GatewayTransaction::STATUS_FAILED;
            $tx->completed_at = now();
            $tx->last_error = mb_substr($reason, 0, 1000);
            $tx->pushMeta('payout_failed_refunded', ['by' => $actor]);
            $tx->save();

            ActivityLog::log('Auto Withdrawal Refunded', "Gateway payout {$tx->reference} failed and was refunded (by {$actor}): {$reason}", 'system', null, 'MHPay');

            return $tx;
        });
    }

    /* ====================================================================== */

    public function sync(GatewayTransaction $tx, string $trigger): GatewayTransaction
    {
        return $tx->type === GatewayTransaction::TYPE_DEPOSIT ? $this->syncDeposit($tx, $trigger) : $this->syncWithdraw($tx, $trigger);
    }

    public function webhookUrl(): string
    {
        return rtrim((string) config('app.url'), '/') . '/api/payment/mhpay/webhook';
    }

    private function newReference(string $prefix): string
    {
        return $prefix . now()->format('ymdHis') . strtoupper(Str::random(8));
    }

    /** Gateway-supplied logo: only absolute http(s) URLs are passed to the browser (no javascript:/data: etc.). */
    /**
     * Gateway-supplied method logo, for an <img src>. Any image format the browser renders is allowed
     * (PNG, JPG/JPEG, WEBP, SVG, GIF, AVIF, ICO...): the format is never checked, only that the URL is safe.
     * Accepted: absolute http(s) URLs (kept as sent; spaces are percent-encoded), protocol-relative
     * "//host/x.svg" (=> https), paths relative to the gateway host, and base64 data:image/* URIs.
     * Anything else (javascript:, other schemes, quotes/angle brackets, oversized values) => null.
     */
    private function safeLogoUrl($url): ?string
    {
        $url = is_string($url) ? trim($url) : '';
        if ($url === '' || preg_match('/[\x00-\x1F\x7F"\'<>\\\\`]/', $url)) {
            return null;
        }

        if (stripos($url, 'data:') === 0) {
            $isImage = preg_match('#^data:image/(png|jpe?g|webp|gif|svg\+xml|avif|bmp|x-icon|vnd\.microsoft\.icon);base64,[A-Za-z0-9+/=]+$#i', $url);
            return $isImage && strlen($url) <= 300000 ? $url : null;
        }

        if (mb_strlen($url) > 1000) {
            return null;
        }
        if (str_starts_with($url, '//')) {
            $url = 'https:' . $url;
        } elseif (!preg_match('#^[a-z][a-z0-9+.-]*:#i', $url)) {
            // Relative path: resolve against the gateway host
            $base = parse_url(MhPayConfig::baseUrl());
            if (empty($base['scheme']) || empty($base['host'])) {
                return null;
            }
            $url = $base['scheme'] . '://' . $base['host'] . (isset($base['port']) ? ':' . $base['port'] : '') . '/' . ltrim($url, '/');
        }

        $url = str_replace(' ', '%20', $url);
        $parts = parse_url($url);
        $scheme = strtolower((string) ($parts['scheme'] ?? ''));

        return in_array($scheme, ['http', 'https'], true) && !empty($parts['host']) ? $url : null;
    }

    private function isHttpsUrl(string $url): bool
    {
        return filter_var($url, FILTER_VALIDATE_URL) !== false && str_starts_with(strtolower($url), 'https://');
    }

    private function parseTime($value): ?\Illuminate\Support\Carbon
    {
        try {
            return $value ? \Illuminate\Support\Carbon::parse($value)->setTimezone((string) config('app.timezone', 'UTC')) : null;
        } catch (\Throwable $e) {
            return null;
        }
    }
}
