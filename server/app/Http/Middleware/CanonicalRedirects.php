<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Symfony\Component\HttpFoundation\Response;

/**
 * Sends one permanent redirect to the canonical address: the www alias to the APP_URL host,
 * trailing slashes removed, and old WordPress paths to their new pages.
 */
class CanonicalRedirects
{
    /**
     * @param  Closure(Request): (Response)  $next
     */
    public function handle(Request $request, Closure $next): Response
    {
        if (! $request->isMethodSafe()) {
            return $next($request);
        }

        $pathInfo = $request->getPathInfo();
        $path = trim($pathInfo, '/');
        $legacyTarget = $this->legacyTarget($path);
        $isWwwAlias = $this->isWwwAlias($request);
        $hasTrailingSlash = $path !== '' && str_ends_with($pathInfo, '/');

        if ($legacyTarget === null && ! $isWwwAlias && ! $hasTrailingSlash) {
            return $next($request);
        }

        $root = $isWwwAlias ? rtrim((string) config('app.url'), '/') : $request->getSchemeAndHttpHost().$request->getBaseUrl();

        if ($legacyTarget !== null) {
            $target = Str::startsWith($legacyTarget, ['http://', 'https://']) ? $legacyTarget : $root.rtrim('/'.ltrim($legacyTarget, '/'), '/');
        } else {
            $query = $request->getQueryString();
            $target = $root.($path !== '' ? '/'.$path : '').($query !== null ? '?'.$query : '');
        }

        return new RedirectResponse($target, 301);
    }

    private function legacyTarget(string $path): ?string
    {
        if ($path === '') {
            return null;
        }

        $path = Str::lower(rawurldecode($path));
        foreach ((array) config('seo.legacy_redirects', []) as $old => $target) {
            $old = Str::lower(trim((string) $old, '/'));
            $matches = str_ends_with($old, '/*')
                ? $path === substr($old, 0, -2) || str_starts_with($path, substr($old, 0, -1))
                : $path === $old;
            if ($matches) {
                return (string) $target;
            }
        }

        return null;
    }

    private function isWwwAlias(Request $request): bool
    {
        $canonicalHost = parse_url((string) config('app.url'), PHP_URL_HOST);

        return is_string($canonicalHost) && ! str_starts_with($canonicalHost, 'www.')
            && Str::lower($request->getHost()) === 'www.'.Str::lower($canonicalHost);
    }
}
