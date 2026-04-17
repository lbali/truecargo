<?php

declare(strict_types=1);

namespace TrueCargo\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Webhook rotası için IP allowlist middleware.
 *
 * `truecargo.webhook.allowed_ips` boş bir liste ise middleware "pass-through"
 * davranışı gösterir (tüm IP'ler kabul edilir). Liste dolu ise yalnızca listede
 * yer alan IP veya CIDR bloklarından gelen istekler geçirilir; aksi halde 403
 * döner.
 *
 * Güvenilir proxy arkasında çalışırken Laravel'in `TrustProxies` middleware'i
 * ile birlikte kullanılmalıdır; aksi halde yük dengeleyici IP'si görünür.
 */
final class IpAllowlistMiddleware
{
    public function handle(Request $request, Closure $next): Response
    {
        /** @var list<string> $allowed */
        $allowed = (array) config('truecargo.webhook.allowed_ips', []);

        if ($allowed === []) {
            return $next($request);
        }

        $clientIp = $request->ip() ?? '';

        foreach ($allowed as $rule) {
            if ($this->matches($clientIp, (string) $rule)) {
                return $next($request);
            }
        }

        abort(403, 'TrueCargo: kaynak IP webhook allowlist\'te yok.');
    }

    private function matches(string $clientIp, string $rule): bool
    {
        $rule = trim($rule);

        if ($rule === '') {
            return false;
        }

        if (! str_contains($rule, '/')) {
            return $clientIp === $rule;
        }

        [$subnet, $mask] = explode('/', $rule, 2);
        $maskBits = (int) $mask;

        if (! filter_var($subnet, FILTER_VALIDATE_IP, FILTER_FLAG_IPV4)
            || ! filter_var($clientIp, FILTER_VALIDATE_IP, FILTER_FLAG_IPV4)) {
            return false;
        }

        $clientLong = ip2long($clientIp);
        $subnetLong = ip2long($subnet);

        if ($clientLong === false || $subnetLong === false) {
            return false;
        }

        $maskLong = $maskBits === 0 ? 0 : (-1 << (32 - $maskBits)) & 0xFFFFFFFF;

        return ($clientLong & $maskLong) === ($subnetLong & $maskLong);
    }
}
