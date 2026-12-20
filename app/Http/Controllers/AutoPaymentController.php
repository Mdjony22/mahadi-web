<?php

namespace App\Http\Controllers;

use App\Models\GatewayTransaction;
use App\Models\Player;
use App\Services\MhPay\AutoPaymentService;
use App\Services\MhPay\MhPayClient;
use App\Services\MhPay\MhPayConfig;
use App\Support\PlayerLang;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Log;

/**
 * Player-facing automatic deposit / withdrawal endpoints and the MHPay webhook.
 * Active only when the admin has turned the manual system OFF (and the gateway is configured).
 */
class AutoPaymentController extends Controller
{
    public function __construct(private AutoPaymentService $service)
    {
    }

    private function player(): ?Player
    {
        $auth = Auth::guard('player')->user() ?? Auth::user();
        if (!$auth) {
            return null;
        }
        $player = $auth instanceof Player ? Player::find($auth->id) : Player::where('username', $auth->username ?? null)->first();
        return $player;
    }

    private function guard(?Player $player, ?string $direction = null): ?JsonResponse
    {
        if (!$player) {
            return response()->json(['success' => false, 'message' => PlayerLang::pick('অনুগ্রহ করে আগে লগইন করুন।', 'Please login first.')], 401);
        }
        if (($player->status ?? 'active') !== 'active' || !($player->is_active ?? true)) {
            return response()->json(['success' => false, 'message' => PlayerLang::pick('আপনার অ্যাকাউন্টটি সক্রিয় নয়।', 'Your account is not active.')], 403);
        }
        $active = match ($direction) {
            'deposit' => MhPayConfig::depositAutomaticActive(),
            'withdraw' => MhPayConfig::withdrawAutomaticActive(),
            default => MhPayConfig::automaticActive(),
        };
        if (!$active) {
            return response()->json(['success' => false, 'message' => PlayerLang::pick('অটোমেটিক পেমেন্ট এই মুহূর্তে উপলব্ধ নয়।', 'Automatic payment is not available right now.')], 403);
        }
        return null;
    }

    /** POST /api/player/auto-deposit/create {amount, gateway_id?, gateway_code?, payment_type?} */
    public function createDeposit(Request $request): JsonResponse
    {
        $player = $this->player();
        if ($resp = $this->guard($player, 'deposit')) {
            return $resp;
        }

        $request->validate([
            'amount' => 'required|numeric|min:1|max:10000000',
            'gateway_id' => 'nullable|string|max:100',
            'gateway_code' => 'nullable|string|max:100',
            'payment_type' => 'nullable|string|max:40',
        ]);

        try {
            $tx = $this->service->createDeposit(
                $player,
                (float) $request->amount,
                $request->filled('gateway_id') ? (string) $request->gateway_id : null,
                $request->filled('gateway_code') ? (string) $request->gateway_code : null,
                $request->filled('payment_type') ? (string) $request->payment_type : null
            );
        } catch (\DomainException $e) {
            return response()->json(['success' => false, 'message' => $e->getMessage()], 422);
        }

        $url = $tx->effectiveCheckoutUrl();

        return response()->json([
            'success' => true,
            'reference' => $tx->reference,
            'status' => $tx->status,
            'amount' => (float) $tx->amount,
            'method_name' => $tx->method_name,
            'method_code' => $tx->method_code,
            'payment_type' => $tx->payment_type,
            'checkout_url' => $url,
            'payment_url' => $url,
            'expires_at' => optional($tx->expires_at)->toIso8601String(),
        ]);
    }

    /** POST /api/player/auto-deposit/{reference}/reopen — verifies backend status before returning checkout URL. */
    public function reopenDeposit(string $reference): JsonResponse
    {
        $player = $this->player();
        if ($resp = $this->guard($player, 'deposit')) {
            return $resp;
        }

        $tx = GatewayTransaction::where('reference', $reference)
            ->where('type', GatewayTransaction::TYPE_DEPOSIT)
            ->where('player_id', $player->id)
            ->first();
        if (!$tx) {
            return response()->json(['success' => false, 'message' => PlayerLang::pick('ইনভয়েসটি পাওয়া যায়নি।', 'Invoice not found.')], 404);
        }

        try {
            $tx = $this->service->reopenDeposit($tx);
        } catch (\DomainException $e) {
            return response()->json([
                'success' => false,
                'status' => $tx->fresh()?->status ?? $tx->status,
                'message' => $e->getMessage(),
            ], 422);
        }

        $url = $tx->effectiveCheckoutUrl();

        return response()->json([
            'success' => true,
            'reference' => $tx->reference,
            'status' => $tx->status,
            'amount' => (float) $tx->amount,
            'method_name' => $tx->method_name,
            'method_code' => $tx->method_code,
            'payment_type' => $tx->payment_type,
            'checkout_url' => $url,
            'redirect_url' => $url,
            'expires_at' => optional($tx->expires_at)->toIso8601String(),
        ]);
    }

    /** POST /api/player/auto-deposit/{reference}/verify — re-checks with the gateway (never trusts the browser). */
    public function verifyDeposit(string $reference): JsonResponse
    {
        $player = $this->player();
        if (!$player) {
            return response()->json(['success' => false, 'message' => PlayerLang::pick('অনুগ্রহ করে আগে লগইন করুন।', 'Please login first.')], 401);
        }

        $tx = GatewayTransaction::where('reference', $reference)
            ->where('type', GatewayTransaction::TYPE_DEPOSIT)
            ->where('player_id', $player->id) // ownership
            ->first();
        if (!$tx) {
            return response()->json(['success' => false, 'message' => PlayerLang::pick('পেমেন্টটি পাওয়া যায়নি।', 'Payment not found.')], 404);
        }

        $tx = $this->service->syncDeposit($tx, 'player_return');
        $player->refresh();

        return response()->json([
            'success' => true,
            'status' => $tx->status,
            'amount' => (float) $tx->amount,
            'reference' => $tx->reference,
            'balance' => (float) $player->balance,
            'message' => match ($tx->status) {
                GatewayTransaction::STATUS_SUCCESS => PlayerLang::pick('ডিপোজিট সফল হয়েছে!', 'Deposit successful.'),
                GatewayTransaction::STATUS_MANUAL_PENDING => PlayerLang::pick('পেমেন্টটি ম্যানুয়াল পেন্ডিং অবস্থায় আছে। অনুমোদনের পর ব্যালেন্স যোগ হবে।', 'Payment is in Manual Pending status and awaiting approval.'),
                GatewayTransaction::STATUS_CANCELLED => PlayerLang::pick('পেমেন্ট বাতিল করা হয়েছে।', 'Payment cancelled.'),
                GatewayTransaction::STATUS_EXPIRED => PlayerLang::pick('পেমেন্ট সেশনের মেয়াদ শেষ।', 'Payment session expired.'),
                GatewayTransaction::STATUS_NEEDS_REVIEW => PlayerLang::pick('পেমেন্টটি যাচাই করা হচ্ছে, অনুগ্রহ করে অপেক্ষা করুন।', 'Payment is under review. Please wait.'),
                default => PlayerLang::pick('পেমেন্ট এখনও নিশ্চিত হয়নি।', 'Payment not confirmed yet.'),
            },
        ]);
    }

    /** POST /api/player/auto-withdraw/submit {method_code, amount, account_details{}} */
    public function submitWithdraw(Request $request): JsonResponse
    {
        $player = $this->player();
        if ($resp = $this->guard($player, 'withdraw')) {
            return $resp;
        }

        // Same pre-condition as the manual withdrawal
        if (!$player->isPhoneVerified()) {
            return response()->json([
                'success' => false,
                'requires_phone_verification' => true,
                'message' => PlayerLang::pick('উইথড্র করার আগে আপনার ফোন নম্বর ভেরিফাই করা আবশ্যক।', 'You must verify your phone number before withdrawing.'),
            ], 403);
        }

        $request->validate([
            'method_code' => 'required|string|max:50',
            'amount' => 'required|numeric|min:1|max:10000000',
            'account_details' => 'required|array|max:10',
            'account_details.*' => 'nullable|string|max:100',
        ]);

        try {
            $tx = $this->service->submitWithdraw($player, (string) $request->method_code, (float) $request->amount, (array) $request->account_details);
        } catch (\DomainException $e) {
            return response()->json(['success' => false, 'message' => $e->getMessage()], 422);
        }

        $player->refresh();
        $failed = $tx->status === GatewayTransaction::STATUS_FAILED;

        return response()->json([
            'success' => !$failed,
            'status' => $tx->status,
            'reference' => $tx->reference,
            'remaining_balance' => (float) $player->balance,
            'message' => $failed
                ? PlayerLang::pick('উইথড্র প্রসেস করা যায়নি, টাকা আপনার ব্যালেন্সে ফেরত দেওয়া হয়েছে।', 'Withdrawal could not be processed; the amount has been refunded.')
                : PlayerLang::pick('উইথড্র রিকোয়েস্ট সফলভাবে পাঠানো হয়েছে।', 'Withdrawal submitted successfully.'),
        ], $failed ? 422 : 200);
    }

    /**
     * POST /api/payment/mhpay/webhook  (payment.* and withdraw.* events)
     * Signature: X-MHPAY-Signature-V2 (timestamp + delivery id bound, 300 s tolerance) or, for test pings,
     * the V1 X-MHPAY-Signature; HMAC-SHA256 of the raw body, constant-time compare. Unsigned webhooks are rejected.
     * The payload is only used to locate the session: the outcome is always fetched from the verify/status API,
     * so a replayed or duplicated delivery cannot apply anything twice.
     */
    public function webhook(Request $request): JsonResponse
    {
        $raw = (string) $request->getContent();

        // Event name is read from the (not yet verified) body only to decide whether the legacy, untimestamped
        // V1 signature may be accepted: per the MHPAY docs V1 is used for test pings only, so a captured V1
        // delivery can never be replayed to change a real payment.
        $unverified = json_decode($raw, true);
        $claimedEvent = (string) ((is_array($unverified) ? ($unverified['event'] ?? null) : null) ?? $request->header('X-MHPAY-Event', ''));
        $allowV1 = str_ends_with(strtolower($claimedEvent), '.test_ping');
        $headerDelivery = $request->header('X-MHPAY-Delivery');
        $bodyDelivery = is_array($unverified) && is_scalar($unverified['id'] ?? null) ? (string) $unverified['id'] : null;

        $matched = null;
        foreach (MhPayConfig::webhookSecrets() as $secret) {
            // Delivery id only from the header (it is part of the signed string); '' tries the t.body variant.
            foreach (array_unique(array_filter([$headerDelivery, ''], fn ($d) => $d !== null)) as $deliveryCandidate) {
                $matched = MhPayClient::matchWebhookSignature(
                    $raw,
                    $request->header('X-MHPAY-Signature'),
                    $request->header('X-MHPAY-Signature-V2'),
                    $deliveryCandidate,
                    $secret,
                    300,
                    null,
                    $allowV1
                );
                if ($matched !== null) {
                    break 2;
                }
            }
        }
        if ($matched === null) {
            // Diagnostics only (no secret, signature or body is logged): tells whether a header is missing,
            // the clock is skewed, or the secret/format does not match.
            $v2 = MhPayClient::parseV2Header((string) $request->header('X-MHPAY-Signature-V2', ''));
            Log::warning('MHPay webhook rejected: invalid or missing signature.', [
                'ip' => $request->ip(),
                'event' => mb_substr($claimedEvent, 0, 60),
                'has_v1' => $request->headers->has('X-MHPAY-Signature'),
                'has_v2' => $request->headers->has('X-MHPAY-Signature-V2'),
                'has_delivery_header' => $headerDelivery !== null && $headerDelivery !== '',
                'v2_keys' => array_keys($v2),
                'clock_skew_s' => isset($v2['t']) && ctype_digit($v2['t']) ? time() - (int) $v2['t'] : null,
                'secrets_configured' => count(MhPayConfig::webhookSecrets()),
                'body_bytes' => strlen($raw),
            ]);
            return response()->json(['success' => false, 'message' => 'Invalid signature'], 401);
        }

        $payload = $unverified;
        if (!is_array($payload)) {
            return response()->json(['success' => false, 'message' => 'Invalid JSON'], 400);
        }
        if ($matched !== 'v2:t.delivery.body') {
            Log::info("MHPay webhook accepted with signature variant {$matched}.");
        }
        $data = is_array($payload['data'] ?? null) ? $payload['data'] : $payload;
        $event = (string) ($payload['event'] ?? $request->header('X-MHPAY-Event', ''));
        $deliveryId = $headerDelivery ?? $bodyDelivery;

        if (str_ends_with($event, '.test_ping')) {
            Log::info("MHPay webhook test ping '{$event}' received.");
            return response()->json(['success' => true, 'received' => true]);
        }

        $tx = null;
        $isWithdrawEvent = str_starts_with(strtolower($event), 'withdraw.');
        if ($isWithdrawEvent) {
            if (!empty($data['requestRef'])) {
                $tx = GatewayTransaction::where('request_ref', (string) $data['requestRef'])->where('type', GatewayTransaction::TYPE_WITHDRAW)->first();
            }
            if (!$tx && !empty($data['referenceId'])) {
                $tx = GatewayTransaction::where('reference', (string) $data['referenceId'])->where('type', GatewayTransaction::TYPE_WITHDRAW)->first();
            }
        } else {
            $trackingUuid = $data['trackingUuid'] ?? $data['trxUuid'] ?? null;
            if (!empty($trackingUuid)) {
                $tx = GatewayTransaction::where('tracking_uuid', (string) $trackingUuid)->where('type', GatewayTransaction::TYPE_DEPOSIT)->first();
            }
            if (!$tx && !empty($data['externalOrderId'])) {
                $tx = GatewayTransaction::where('reference', (string) $data['externalOrderId'])->where('type', GatewayTransaction::TYPE_DEPOSIT)->first();
            }
        }

        if (!$tx) {
            Log::info("MHPay webhook '{$event}' for unknown session ignored.");
            return response()->json(['success' => true, 'received' => true]);
        }

        try {
            if ($tx->type === GatewayTransaction::TYPE_DEPOSIT) {
                $this->service->processDepositWebhook(
                    $tx,
                    $event,
                    $payload,
                    is_string($deliveryId) ? $deliveryId : null,
                    $request->ip()
                );
            } else {
                $this->service->recordWithdrawWebhook(
                    $tx,
                    $event,
                    $payload,
                    is_string($deliveryId) ? $deliveryId : null,
                    $request->ip()
                );
            }
        } catch (\Throwable $e) {
            report($e);
            // MHPAY does not retry webhooks; the every-minute reconcile job picks this transaction up.
            return response()->json(['success' => false, 'message' => 'Processing error'], 500);
        }

        return response()->json(['success' => true, 'received' => true]);
    }
}
