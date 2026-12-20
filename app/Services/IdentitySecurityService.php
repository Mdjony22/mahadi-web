<?php

namespace App\Services;

use App\Models\Player;
use App\Models\Agent;

class IdentitySecurityService
{
    /**
     * Normalize a phone number to standard format (e.g. '01712345678')
     */
    public static function normalizePhone(?string $phone): ?string
    {
        if (empty($phone)) {
            return null;
        }

        // Keep digits only
        $digits = preg_replace('/\D/', '', $phone);

        // Strip leading country code 88 if present
        if (str_starts_with($digits, '880') && strlen($digits) === 13) {
            $digits = substr($digits, 2);
        }

        return $digits;
    }

    /**
     * Helper to get common phone variations for query matching
     */
    public static function getPhoneVariants(string $phone): array
    {
        $normalized = self::normalizePhone($phone);
        if (!$normalized) {
            return array_filter([$phone]);
        }

        return array_unique(array_filter([
            $phone,
            $normalized,
            '88' . $normalized,
            '+88' . $normalized,
        ]));
    }

    /**
     * PLAYER / USER SCOPE: Check if phone is taken by another player.
     * STRICT SEPARATION: NEVER checks Agent table.
     */
    public static function isUserPhoneTaken(string $phone, ?int $excludePlayerId = null): bool
    {
        $phoneVariants = self::getPhoneVariants($phone);
        if (empty($phoneVariants)) {
            return false;
        }

        $pQuery = Player::whereIn('phone', $phoneVariants);
        if ($excludePlayerId) {
            $pQuery->where('id', '!=', $excludePlayerId);
        }

        return $pQuery->exists();
    }

    /**
     * PLAYER / USER SCOPE: Check if email is taken by another player.
     * STRICT SEPARATION: NEVER checks Agent table.
     */
    public static function isUserEmailTaken(?string $email, ?int $excludePlayerId = null): bool
    {
        if (empty($email)) {
            return false;
        }

        $cleanEmail = strtolower(trim($email));

        $pQuery = Player::whereRaw('LOWER(email) = ?', [$cleanEmail]);
        if ($excludePlayerId) {
            $pQuery->where('id', '!=', $excludePlayerId);
        }

        return $pQuery->exists();
    }

    /**
     * AGENT SCOPE: Check if phone is taken by another agent.
     * STRICT SEPARATION: NEVER checks Player table.
     */
    public static function isAgentPhoneTaken(string $phone, ?int $excludeAgentId = null): bool
    {
        $phoneVariants = self::getPhoneVariants($phone);
        if (empty($phoneVariants)) {
            return false;
        }

        $aQuery = Agent::whereIn('phone', $phoneVariants);
        if ($excludeAgentId) {
            $aQuery->where('id', '!=', $excludeAgentId);
        }
        return $aQuery->exists();
    }

    /**
     * AGENT SCOPE: Check if email is taken by another agent.
     * STRICT SEPARATION: NEVER checks Player table.
     */
    public static function isAgentEmailTaken(?string $email, ?int $excludeAgentId = null): bool
    {
        if (empty($email)) {
            return false;
        }

        $cleanEmail = strtolower(trim($email));
        $aQuery = Agent::whereRaw('LOWER(email) = ?', [$cleanEmail]);
        if ($excludeAgentId) {
            $aQuery->where('id', '!=', $excludeAgentId);
        }
        return $aQuery->exists();
    }

    /**
     * General phone check routed safely according to context.
     * Guaranteed no cross-role interference.
     */
    public static function isPhoneTaken(string $phone, ?int $excludeId = null, ?string $excludeTable = null, array $extraExcludes = []): bool
    {
        if ($excludeTable === 'agents') {
            return self::isAgentPhoneTaken($phone, $excludeId);
        }
        return self::isUserPhoneTaken($phone, $excludeId);
    }

    /**
     * General email check routed safely according to context.
     * Guaranteed no cross-role interference.
     */
    public static function isEmailTaken(?string $email, ?int $excludeId = null, ?string $excludeTable = null, array $extraExcludes = []): bool
    {
        if ($excludeTable === 'agents') {
            return self::isAgentEmailTaken($email, $excludeId);
        }
        return self::isUserEmailTaken($email, $excludeId);
    }

    /**
     * Fallback for any dynamic call.
     */
    public static function __callStatic(string $name, array $arguments)
    {
        if (stripos($name, 'phone') !== false) {
            $phone = $arguments[0] ?? '';
            $excludeId = $arguments[1] ?? null;
            return self::isUserPhoneTaken((string)$phone, $excludeId ? (int)$excludeId : null);
        }

        if (stripos($name, 'email') !== false) {
            $email = $arguments[0] ?? null;
            $excludeId = $arguments[1] ?? null;
            return self::isUserEmailTaken($email ? (string)$email : null, $excludeId ? (int)$excludeId : null);
        }

        return false;
    }
}
