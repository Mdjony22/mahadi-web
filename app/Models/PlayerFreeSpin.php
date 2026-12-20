<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use App\Traits\HasBdTimezone;

class PlayerFreeSpin extends Model
{
    use HasFactory, HasBdTimezone;

    protected $table = 'player_free_spins';

    protected $fillable = [
        'player_id',
        'spin_date',
        'reward_id',
        'reward_type',
        'reward_amount',
        'voucher_id',
        'transaction_id',
        'status',
        'reference_id',
        'ip_address',
        'user_agent',
    ];

    protected function casts(): array
    {
        return [
            'spin_date' => 'date:Y-m-d',
            'reward_amount' => 'decimal:2',
        ];
    }

    public function setSpinDateAttribute($value): void
    {
        $this->attributes['spin_date'] = $value ? \Carbon\Carbon::parse($value)->format('Y-m-d') : null;
    }

    public function player(): BelongsTo
    {
        return $this->belongsTo(Player::class, 'player_id');
    }

    public function reward(): BelongsTo
    {
        return $this->belongsTo(FreeSpinReward::class, 'reward_id');
    }

    public function voucher(): BelongsTo
    {
        return $this->belongsTo(Voucher::class, 'voucher_id');
    }

    public function transaction(): BelongsTo
    {
        return $this->belongsTo(Transaction::class, 'transaction_id');
    }
}
