<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class GatewayTransaction extends Model
{
    public const TYPE_DEPOSIT = 'deposit';
    public const TYPE_WITHDRAW = 'withdraw';

    public const STATUS_INITIATING = 'initiating';
    public const STATUS_PENDING = 'pending';
    public const STATUS_MANUAL_PENDING = 'manual_pending';
    public const STATUS_SUBMITTING = 'submitting';
    public const STATUS_SUBMIT_UNKNOWN = 'submit_unknown';
    public const STATUS_SUCCESS = 'success';
    public const STATUS_FAILED = 'failed';
    public const STATUS_CANCELLED = 'cancelled';
    public const STATUS_EXPIRED = 'expired';
    public const STATUS_NEEDS_REVIEW = 'needs_review';

    public const TERMINAL_STATUSES = [
        self::STATUS_SUCCESS, self::STATUS_FAILED, self::STATUS_CANCELLED, self::STATUS_EXPIRED,
    ];

    protected $fillable = [
        'gateway', 'type', 'player_id', 'reference', 'idempotency_key', 'tracking_uuid', 'request_ref',
        'gateway_transaction_id', 'customer_trx_id', 'method_code', 'gateway_id', 'method_name', 'payment_type',
        'amount', 'paid_amount', 'total_deduction', 'currency', 'status', 'gateway_status', 'checkout_url',
        'payment_url', 'account_details', 'deposit_request_id', 'withdrawal_request_id', 'attempts',
        'webhook_events_count', 'last_webhook_event', 'last_webhook_at', 'manual_pending_at',
        'last_checked_at', 'expires_at', 'completed_at', 'last_error', 'meta',
    ];

    protected $casts = [
        'amount' => 'decimal:2',
        'paid_amount' => 'decimal:2',
        'total_deduction' => 'decimal:2',
        'account_details' => 'array',
        'meta' => 'array',
        'attempts' => 'integer',
        'webhook_events_count' => 'integer',
        'last_webhook_at' => 'datetime',
        'manual_pending_at' => 'datetime',
        'last_checked_at' => 'datetime',
        'expires_at' => 'datetime',
        'completed_at' => 'datetime',
    ];

    /** Never leak internal fields to the player SPA. */
    protected $hidden = ['meta', 'idempotency_key', 'last_error', 'account_details'];

    public function player(): BelongsTo
    {
        return $this->belongsTo(Player::class, 'player_id');
    }

    public function webhookEvents(): HasMany
    {
        return $this->hasMany(GatewayWebhookEvent::class, 'gateway_transaction_id');
    }

    public function effectiveCheckoutUrl(): ?string
    {
        return $this->payment_url ?: $this->checkout_url;
    }

    public function canReopen(): bool
    {
        return $this->type === self::TYPE_DEPOSIT
            && $this->status === self::STATUS_PENDING
            && !empty($this->effectiveCheckoutUrl());
    }

    public function isTerminal(): bool
    {
        return in_array($this->status, self::TERMINAL_STATUSES, true);
    }

    /** Append a sanitized gateway response to meta (bounded history for audit). */
    public function pushMeta(string $event, array $data = []): void
    {
        $meta = $this->meta ?? [];
        $history = $meta['history'] ?? [];
        $history[] = ['at' => now()->toIso8601String(), 'event' => $event, 'data' => $data];
        $meta['history'] = array_slice($history, -20);
        $this->meta = $meta;
    }
}
