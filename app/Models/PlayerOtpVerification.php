<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;

class PlayerOtpVerification extends Model
{
    use HasFactory;

    protected $table = 'player_otp_verifications';

    protected $fillable = [
        'player_id',
        'phone',
        'otp_hash',
        'purpose',
        'token',
        'attempts',
        'resend_available_at',
        'expires_at',
        'verified_at',
        'consumed_at',
        'ip_address',
    ];

    protected function casts(): array
    {
        return [
            'attempts' => 'integer',
            'resend_available_at' => 'datetime',
            'expires_at' => 'datetime',
            'verified_at' => 'datetime',
            'consumed_at' => 'datetime',
        ];
    }

    public function player(): BelongsTo
    {
        return $this->belongsTo(Player::class, 'player_id');
    }

    public function isExpired(): bool
    {
        return $this->expires_at === null || $this->expires_at->isPast();
    }

    public function isConsumed(): bool
    {
        return $this->consumed_at !== null;
    }

    public function isVerified(): bool
    {
        return $this->verified_at !== null;
    }

    public function hasExceededAttempts(int $maxAttempts = 5): bool
    {
        return $this->attempts >= $maxAttempts;
    }

    public function verifyCode(string $code): bool
    {
        if ($this->isExpired() || $this->isConsumed() || $this->hasExceededAttempts()) {
            return false;
        }

        $cleanCode = trim($code);
        if (Hash::check($cleanCode, $this->otp_hash)) {
            return true;
        }

        // Increment attempts on failure
        $this->increment('attempts');
        return false;
    }

    public function markAsVerified(): string
    {
        $token = Str::random(64);
        $this->update([
            'verified_at' => now(),
            'token' => $token,
        ]);
        return $token;
    }

    public function markAsConsumed(): void
    {
        $this->update([
            'consumed_at' => now(),
        ]);
    }
}
