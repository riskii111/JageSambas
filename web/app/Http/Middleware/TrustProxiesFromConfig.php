<?php

namespace App\Http\Middleware;

use Illuminate\Http\Middleware\TrustProxies;

class TrustProxiesFromConfig extends TrustProxies
{
    /**
     * Resolve trusted proxies dynamically from cached/runtime configuration.
     *
     * @return array<int, string>|string|null
     */
    protected function proxies(): array|string|null
    {
        if (static::$alwaysTrustProxies) {
            return static::$alwaysTrustProxies;
        }

        $raw = config('app.trusted_proxies', '*');
        if (is_array($raw)) {
            $proxies = array_values(array_filter(
                array_map(static fn ($p): string => trim((string) $p), $raw),
                static fn (string $p): bool => $p !== ''
            ));

            return $proxies === [] ? null : $proxies;
        }

        $trimmed = trim((string) ($raw ?? ''));
        if ($trimmed === '') {
            return null;
        }

        if ($trimmed === '*' || $trimmed === '**') {
            return $trimmed;
        }

        $proxies = array_values(array_filter(
            array_map('trim', explode(',', $trimmed)),
            static fn (string $p): bool => $p !== ''
        ));

        return $proxies === [] ? null : $proxies;
    }
}
