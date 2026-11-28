<?php

declare(strict_types=1);

namespace App\Http\Middleware;

use Illuminate\Http\Middleware\TrustProxies;

/**
 * Trusts the proxies listed in config('app.trusted_proxies') (TRUSTED_PROXIES), read per
 * request so a cached config works. Only needed behind an HTTPS-terminating proxy such as
 * the Codespaces port forwarder; a normal VPS install leaves it empty.
 */
final class TrustConfiguredProxies extends TrustProxies
{
    /**
     * @return array<int, string>|string|null
     */
    protected function proxies()
    {
        $proxies = config('app.trusted_proxies');

        if (! is_string($proxies) || trim($proxies) === '') {
            return parent::proxies();
        }

        return trim($proxies) === '*' ? '*' : array_map(trim(...), explode(',', $proxies));
    }
}
