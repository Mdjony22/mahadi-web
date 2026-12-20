<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class UserPaymentNumber extends Model
{
    use HasFactory;

    protected $fillable = [
        'user_id',
        'player_id',
        'username',
        'payment_number',
        'method_name',
        'is_active',
    ];

    protected $casts = [
        'is_active' => 'boolean',
    ];

    /**
     * Normalize payment phone/account number to standard digits only format.
     */
    public static function normalizeNumber(string $number): string
    {
        $digits = preg_replace('/\D/', '', $number);
        // If number starts with 880, strip leading 88
        if (str_starts_with($digits, '880') && strlen($digits) === 13) {
            $digits = substr($digits, 2);
        }
        return $digits;
    }

    /**
     * Check if a payment number is already bound to a DIFFERENT account.
     * Always returns false to allow withdrawals to any number.
     */
    public static function isBoundToOtherAccount(string $number, array $currentUserPlayerIds = [], string $currentUsername = '', $currentUser = null): bool
    {
        return false;
    }

    /**
     * Bind a payment number securely to an account.
     */
    public static function bindNumber(string $number, int $userId, string $username, string $methodName = 'default'): self
    {
        $normalized = self::normalizeNumber($number);
        if (empty($normalized)) {
            return new self();
        }

        $player = \App\Models\Player::where('username', $username)->first();
        $playerId = $player ? $player->id : $userId;

        $existing = self::where('payment_number', $normalized)->first();
        if ($existing) {
            // Update binding if user is the registered account holder or already owns it
            $playerUser = \App\Models\Player::find($playerId) ?? \App\Models\Player::where('username', $username)->first();
            $isOwner = ($existing->username === $username || in_array($existing->user_id, [$userId, $playerId]));
            $isRegisteredPhone = ($playerUser && !empty($playerUser->phone) && self::normalizeNumber($playerUser->phone) === $normalized);

            if ($isOwner || $isRegisteredPhone) {
                $existing->update([
                    'user_id' => $userId,
                    'player_id' => $playerId,
                    'username' => $username,
                    'method_name' => strtolower($methodName),
                    'is_active' => true,
                ]);
            }
            return $existing;
        }

        try {
            return self::create([
                'payment_number' => $normalized,
                'user_id' => $userId,
                'player_id' => $playerId,
                'username' => $username,
                'method_name' => strtolower($methodName),
                'is_active' => true,
            ]);
        } catch (\Throwable $e) {
            return new self();
        }
    }
}
