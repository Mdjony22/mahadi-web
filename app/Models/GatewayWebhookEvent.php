<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class GatewayWebhookEvent extends Model
{
    protected $fillable = [
        'gateway_transaction_id',
        'delivery_id',
        'event',
        'incoming_status',
        'previous_status',
        'resulting_status',
        'is_duplicate',
        'payload',
        'ip_address',
        'processed_at',
    ];

    protected $casts = [
        'is_duplicate' => 'boolean',
        'payload' => 'array',
        'processed_at' => 'datetime',
    ];

    public function gatewayTransaction(): BelongsTo
    {
        return $this->belongsTo(GatewayTransaction::class, 'gateway_transaction_id');
    }
}
