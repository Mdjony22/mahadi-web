<?php

namespace App\Services;

use App\Models\Player;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;

class TotpService
{
    protected const BASE32_CHARS = 'ABCDEFGHIJKLMNOPQRSTUVWXYZ234567';

    public function __construct(
        protected QrCodeService $qrCodeService
    ) {}

    /**
     * Generate random Base32 secret for Google Authenticator (16 chars = 80 bits entropy)
     */
    public function generateSecret(int $length = 16): string
    {
        $secret = '';
        $max = strlen(self::BASE32_CHARS) - 1;
        for ($i = 0; $i < $length; $i++) {
            $secret .= self::BASE32_CHARS[random_int(0, $max)];
        }
        return $secret;
    }

    /**
     * Generate standard otpauth URI
     */
    public function getOtpAuthUri(string $username, string $secret, ?string $issuer = null): string
    {
        $issuer = $issuer ?: config('app.name', 'Platform');
        $cleanIssuer = rawurlencode($issuer);
        $cleanUsername = rawurlencode($username);
        $cleanSecret = rawurlencode($secret);

        return "otpauth://totp/{$cleanIssuer}:{$cleanUsername}?secret={$cleanSecret}&issuer={$cleanIssuer}&algorithm=SHA1&digits=6&period=30";
    }

    /**
     * Decode standard Base32 string to binary bytes
     */
    public function base32Decode(string $b32): string
    {
        $clean = strtoupper(trim($b32));
        $buffer = 0;
        $bitsLeft = 0;
        $output = '';

        $length = strlen($clean);
        for ($i = 0; $i < $length; $i++) {
            $char = $clean[$i];
            if ($char === '=') break;

            $val = strpos(self::BASE32_CHARS, $char);
            if ($val === false) continue;

            $buffer = ($buffer << 5) | $val;
            $bitsLeft += 5;

            if ($bitsLeft >= 8) {
                $bitsLeft -= 8;
                $output .= chr(($buffer >> $bitsLeft) & 0xFF);
            }
        }

        return $output;
    }

    /**
     * Calculate 6-digit TOTP code for given secret and timestamp
     */
    public function calculateCode(string $secret, ?int $timestamp = null): string
    {
        $timestamp = $timestamp ?? time();
        $timeSlice = (int) floor($timestamp / 30);

        $secretBinary = $this->base32Decode($secret);
        // Pack into 8-byte big-endian integer
        $timeBinary = pack('N*', 0) . pack('N*', $timeSlice);

        $hmac = hash_hmac('sha1', $timeBinary, $secretBinary, true);
        $offset = ord(substr($hmac, -1)) & 0x0F;
        $unpacked = unpack('N', substr($hmac, $offset, 4));
        $value = $unpacked[1] & 0x7FFFFFFF;

        return str_pad((string)($value % 1000000), 6, '0', STR_PAD_LEFT);
    }

    /**
     * Verify submitted 6-digit TOTP code
     *
     * @param string $secret
     * @param string $code
     * @param int $discrepancy +/- 1 window (30 seconds before and after)
     * @param int|null $timestamp
     * @param Player|null $player For replay protection
     * @return bool
     */
    public function verifyCode(string $secret, string $code, int $discrepancy = 1, ?int $timestamp = null, ?Player $player = null): bool
    {
        $cleanCode = trim($code);
        if (strlen($cleanCode) !== 6 || !ctype_digit($cleanCode)) {
            return false;
        }

        $currentTime = $timestamp ?? time();
        $currentSlice = (int) floor($currentTime / 30);

        for ($i = -$discrepancy; $i <= $discrepancy; $i++) {
            $slice = $currentSlice + $i;
            $calculated = $this->calculateCode($secret, $slice * 30);

            if (hash_equals($calculated, $cleanCode)) {
                // Check replay attack protection if player is provided
                if ($player) {
                    $cacheKey = "totp_used_{$player->id}_{$slice}";
                    if (Cache::has($cacheKey)) {
                        return false; // Replayed within same window
                    }
                    Cache::put($cacheKey, true, 90);
                }
                return true;
            }
        }

        return false;
    }

    /**
     * Generate secure recovery codes
     *
     * @param int $count
     * @return array ['plain' => string[], 'hashed' => array]
     */
    public function generateRecoveryCodes(int $count = 8): array
    {
        $plain = [];
        $hashed = [];

        for ($i = 0; $i < $count; $i++) {
            $code = strtoupper(Str::random(5)) . '-' . strtoupper(Str::random(5));
            $plain[] = $code;
            $hashed[] = [
                'code_hash' => Hash::make($code),
                'used' => false,
                'used_at' => null,
            ];
        }

        return [
            'plain' => $plain,
            'hashed' => $hashed,
        ];
    }

    /**
     * Verify and consume a single-use recovery code
     */
    public function verifyAndConsumeRecoveryCode(Player $player, string $code): bool
    {
        $cleanCode = strtoupper(trim($code));
        $codes = $player->two_factor_recovery_codes;

        if (!is_array($codes) || empty($codes)) {
            return false;
        }

        foreach ($codes as $index => $item) {
            if (!empty($item['used'])) {
                continue;
            }

            if (Hash::check($cleanCode, $item['code_hash'])) {
                $codes[$index]['used'] = true;
                $codes[$index]['used_at'] = now()->toDateTimeString();
                $player->two_factor_recovery_codes = $codes;
                $player->save();
                return true;
            }
        }

        return false;
    }
}
