<?php

namespace App\Services\MhPay;

use App\Models\Setting;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\Log;

/**
 * Gateway configuration stored in `settings`. The Branch API key and webhook secret are stored
 * encrypted (APP_KEY) and are only ever decrypted server-side; they are never sent to the browser.
 */
class MhPayConfig
{
    public const DEFAULT_BASE_URL = '';

    public const KEY_MANUAL_ENABLED = 'payment_manual_enabled';
    public const KEY_AUTO_DEPOSIT_ENABLED = 'mhpay_auto_deposit_enabled';
    public const KEY_AUTO_WITHDRAW_ENABLED = 'mhpay_auto_withdraw_enabled';
    public const KEY_BASE_URL = 'mhpay_base_url';
    public const KEY_API_KEY = 'mhpay_branch_api_key';
    public const KEY_WEBHOOK_SECRET = 'mhpay_webhook_secret';          // account Webhook Signing Secret (whsec_...)
    public const KEY_BRANCH_WEBHOOK_SECRET = 'mhpay_branch_webhook_secret'; // Branch Webhook Secret (whsec_br_...), optional
    public const KEY_SIGN_WITHDRAW = 'mhpay_sign_withdraw_requests';
    public const KEY_ORIGIN = 'mhpay_origin';
    public const KEY_CURRENCY = 'mhpay_currency';
    public const KEY_EXPIRY = 'mhpay_expiry_minutes';
    public const KEY_DEPOSIT_MIN = 'mhpay_deposit_min';
    public const KEY_DEPOSIT_MAX = 'mhpay_deposit_max';

    private static function legacyManualEnabled(): bool
    {
        return Setting::get(self::KEY_MANUAL_ENABLED, '1') !== '0';
    }

    /** Independent Auto Deposit switch (falls back to legacy !manualEnabled when unset). */
    public static function autoDepositEnabled(): bool
    {
        $val = Setting::get(self::KEY_AUTO_DEPOSIT_ENABLED);
        return $val !== null ? $val === '1' : !self::legacyManualEnabled();
    }

    /** Independent Auto Withdraw switch (falls back to legacy !manualEnabled when unset). */
    public static function autoWithdrawEnabled(): bool
    {
        $val = Setting::get(self::KEY_AUTO_WITHDRAW_ENABLED);
        return $val !== null ? $val === '1' : !self::legacyManualEnabled();
    }

    /** Manual system ON when both automatic deposit and automatic withdraw are OFF. */
    public static function manualEnabled(): bool
    {
        return !self::autoDepositEnabled() && !self::autoWithdrawEnabled();
    }

    /** Automatic deposit is active when Auto Deposit is ON and gateway is configured. */
    public static function depositAutomaticActive(): bool
    {
        return self::autoDepositEnabled() && self::isConfigured();
    }

    /** Automatic withdrawal is active when Auto Withdraw is ON and gateway is configured. */
    public static function withdrawAutomaticActive(): bool
    {
        return self::autoWithdrawEnabled() && self::isConfigured();
    }

    /** Automatic mode is active if at least one direction is enabled and the gateway is configured. */
    public static function automaticActive(): bool
    {
        return self::depositAutomaticActive() || self::withdrawAutomaticActive();
    }

    public static function isConfigured(): bool
    {
        return self::apiKey() !== '' && self::origin() !== '';
    }

    public static function baseUrl(): string
    {
        $url = trim((string) Setting::get(self::KEY_BASE_URL, ''));
        $fallback = trim((string) config('services.mhpay.base_url', self::DEFAULT_BASE_URL));
        return rtrim($url !== '' ? $url : $fallback, '/');
    }

    public static function apiKey(): string
    {
        return self::decrypt(Setting::get(self::KEY_API_KEY, ''));
    }

    public static function webhookSecret(): string
    {
        return self::decrypt(Setting::get(self::KEY_WEBHOOK_SECRET, ''));
    }

    public static function branchWebhookSecret(): string
    {
        return self::decrypt(Setting::get(self::KEY_BRANCH_WEBHOOK_SECRET, ''));
    }

    /**
     * Secrets a webhook may be signed with: payment events use the account secret; withdrawal events
     * use the Branch secret when one exists (the account secret otherwise, and on the account-URL fallback).
     */
    public static function webhookSecrets(): array
    {
        return array_values(array_unique(array_filter([self::webhookSecret(), self::branchWebhookSecret()], fn ($s) => $s !== '')));
    }

    /** Must be ON when "Require HMAC Signature on Withdrawal API" is enabled in the MHPAY portal. */
    public static function signWithdrawRequests(): bool
    {
        return Setting::get(self::KEY_SIGN_WITHDRAW, '0') === '1';
    }

    /** Branch Webhook Secret if set, otherwise the account Webhook Signing Secret (as documented). */
    public static function withdrawSigningSecret(): string
    {
        return self::branchWebhookSecret() ?: self::webhookSecret();
    }

    /** Registered Branch domain, sent as X-Domain on every call (required by the gateway). */
    public static function origin(): string
    {
        $origin = trim((string) Setting::get(self::KEY_ORIGIN, ''));
        if ($origin === '') {
            $origin = (string) config('app.url', '');
        }
        $parts = parse_url($origin);
        if (empty($parts['scheme']) || empty($parts['host'])) {
            return '';
        }
        return $parts['scheme'] . '://' . $parts['host'] . (isset($parts['port']) ? ':' . $parts['port'] : '');
    }

    /** True when $url's host is the Branch domain or a subdomain of it (MHPAY's own normalization rules). */
    public static function isOnBranchDomain(string $url): bool
    {
        $norm = fn (string $u) => preg_replace('/^www\./', '', strtolower((string) parse_url($u, PHP_URL_HOST)));
        $branch = $norm(self::origin());
        $host = $norm($url);

        return $branch !== '' && $host !== '' && ($host === $branch || str_ends_with($host, '.' . $branch));
    }

    /** MHPAY supports BDT only. */
    public static function currency(): string
    {
        return 'BDT';
    }

    /** Documented range: 1–1440 minutes, default 15. */
    public static function expiryMinutes(): int
    {
        return max(1, min(1440, (int) Setting::get(self::KEY_EXPIRY, 15)));
    }

    public static function depositMin(): float
    {
        return max(1, (float) Setting::get(self::KEY_DEPOSIT_MIN, 100));
    }

    public static function depositMax(): float
    {
        return max(self::depositMin(), (float) Setting::get(self::KEY_DEPOSIT_MAX, 50000));
    }

    public static function storeSecret(string $key, string $plain): void
    {
        Setting::set($key, $plain === '' ? '' : Crypt::encryptString($plain));
    }

    /** Masked hint for the admin form, e.g. "••••••a1b2". */
    public static function mask(string $plain): string
    {
        return $plain === '' ? '' : str_repeat('•', 6) . substr($plain, -4);
    }

    private static function decrypt($value): string
    {
        $value = (string) $value;
        if ($value === '') {
            return '';
        }
        try {
            return Crypt::decryptString($value);
        } catch (\Throwable $e) {
            Log::error('MHPay: stored credential could not be decrypted (APP_KEY changed?). Re-enter it in Admin > Payment Gateway.');
            return '';
        }
    }
}
