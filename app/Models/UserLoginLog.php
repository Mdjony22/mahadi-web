<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class UserLoginLog extends Model
{
    use \App\Traits\HasBdTimezone;

    protected $fillable = [
        'user_id',
        'ip_address',
        'user_agent',
        'device',
        'logged_in_at',
    ];

    public function getLoggedInAtAttribute($value)
    {
        if (!$value) return null;
        if ($value instanceof \Carbon\Carbon) return $value->copy()->setTimezone('Asia/Dhaka');
        return \Carbon\Carbon::parse($value, 'Asia/Dhaka');
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(Player::class, 'user_id');
    }

    public function player(): BelongsTo
    {
        return $this->belongsTo(Player::class, 'user_id');
    }
}
