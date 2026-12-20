<?php

namespace App\Http\Middleware;

use App\Support\TrustedProxies;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\IpUtils;
use Symfony\Component\HttpFoundation\Response;

/**
 * Fallback for web servers that overwrite X-Forwarded-For with their own peer address: when the resolved client
 * IP is still a Cloudflare edge (so the request provably came through Cloudflare), use CF-Connecting-IP.
 * A request that reaches the origin directly never resolves to a Cloudflare IP, so the header cannot be spoofed.
 */
class ResolveCloudflareClientIp
{
    public function handle(Request $request, Closure $next): Response
    {
        $resolved = (string) $request->ip();
        $cfIp = trim((string) $request->headers->get('CF-Connecting-IP', ''));

        if ($cfIp !== '' && $resolved !== ''
            && filter_var($cfIp, FILTER_VALIDATE_IP) !== false
            && IpUtils::checkIp($resolved, TrustedProxies::CLOUDFLARE)) {
            $request->server->set('REMOTE_ADDR', $cfIp);
            $request->headers->remove('X-Forwarded-For');
        }

        return $next($request);
    }
}
