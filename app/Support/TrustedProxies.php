<?php

namespace App\Support;

/**
 * Proxies whose X-Forwarded-For header is trusted (audit 2026-12-12).
 *
 * Previously `trustProxies(at: '*')` trusted only the immediate peer. Behind Cloudflare (plus a local web server)
 * that made request()->ip() resolve to a Cloudflare edge IP, so every throttle and audit log saw a handful of
 * shared edge IPs. Trusting loopback, private networks and the published Cloudflare ranges restores the real
 * client IP, while a request that reaches the origin directly can no longer spoof its IP via X-Forwarded-For.
 *
 * Cloudflare ranges: https://www.cloudflare.com/ips/ (re-check periodically). Extra proxies can be added
 * with TRUSTED_PROXIES_EXTRA (comma-separated IPs/CIDRs). NOTE: this is read before .env is loaded, so it must
 * be a real server/PHP-FPM environment variable (e.g. `env[TRUSTED_PROXIES_EXTRA]` in the FPM pool), not a .env line.
 *
 * Residual risk: anyone routing through Cloudflare (e.g. a Worker) to the origin IP could still set
 * X-Forwarded-For. Close it on the server: firewall the origin to Cloudflare IPs and enable Authenticated Origin Pulls.
 */
class TrustedProxies
{
    public const LOCAL = [
        '127.0.0.1', '::1',
        '10.0.0.0/8', '172.16.0.0/12', '192.168.0.0/16', 'fc00::/7',
    ];

    public const CLOUDFLARE = [
        '173.245.48.0/20', '103.21.244.0/22', '103.22.200.0/22', '103.31.4.0/22', '141.101.64.0/18',
        '108.162.192.0/18', '190.93.240.0/20', '188.114.96.0/20', '197.234.240.0/22', '198.41.128.0/17',
        '162.158.0.0/15', '104.16.0.0/13', '104.24.0.0/14', '172.64.0.0/13', '131.0.72.0/22',
        '2400:cb00::/32', '2606:4700::/32', '2803:f800::/32', '2405:b500::/32', '2405:8100::/32',
        '2a06:98c0::/29', '2c0f:f248::/32',
    ];

    /** @return array<int, string> */
    public static function all(): array
    {
        $extra = array_filter(array_map('trim', explode(',', (string) ($_ENV['TRUSTED_PROXIES_EXTRA'] ?? $_SERVER['TRUSTED_PROXIES_EXTRA'] ?? getenv('TRUSTED_PROXIES_EXTRA') ?: ''))));

        return array_values(array_unique(array_merge(self::LOCAL, self::CLOUDFLARE, $extra)));
    }
}
