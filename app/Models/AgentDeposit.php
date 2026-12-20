<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class AgentDeposit extends Model
{
    use HasFactory, \App\Traits\HasBdTimezone;

    protected $table = 'agent_deposits';

    protected $fillable = [
        'deposit_number',
        'agent_id',
        'agent_payment_method_id',
        'amount',
        'payment_method_name',
        'sender_number',
        'transaction_id',
        'payment_screenshot',
        'status',
        'admin_note',
        'processed_at',
        'processed_by_admin_id',
    ];

    protected function casts(): array
    {
        return [
            'amount' => 'decimal:2',
            'processed_at' => 'datetime',
        ];
    }

    public function agent(): BelongsTo
    {
        return $this->belongsTo(Agent::class, 'agent_id');
    }

    public function paymentMethod(): BelongsTo
    {
        return $this->belongsTo(AgentPaymentMethod::class, 'agent_payment_method_id');
    }

    public function processedByAdmin(): BelongsTo
    {
        return $this->belongsTo(Admin::class, 'processed_by_admin_id');
    }
}
