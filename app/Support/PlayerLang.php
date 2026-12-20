<?php

namespace App\Support;

/**
 * Picks the language of a player-facing message. The player SPA sends its selected language
 * (Bangla or English) in the `X-Locale` header with every API call. Without the header
 * (Blade pages) the session locale is used; Bangla is the default, matching the SPA's own default.
 */
class PlayerLang
{
    public static function locale(): string
    {
        $request = request();
        $header = strtolower(trim((string) $request?->header('X-Locale', '')));
        if ($header === 'en' || $header === 'bn') {
            return $header;
        }

        $session = $request && $request->hasSession() ? $request->session()->get('locale', 'bn') : 'bn';

        return $session === 'en' ? 'en' : 'bn';
    }

    public static function pick(string $bn, string $en): string
    {
        return self::locale() === 'en' ? $en : $bn;
    }
}
