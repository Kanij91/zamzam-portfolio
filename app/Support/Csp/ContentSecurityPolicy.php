<?php

declare(strict_types=1);

namespace App\Support\Csp;

use Illuminate\Support\Facades\Vite;

final class ContentSecurityPolicy
{
    public static function public(?string $nonce): string
    {
        $scriptSrc = ["'self'"];

        if (is_string($nonce) && $nonce !== '') {
            $scriptSrc[] = "'nonce-{$nonce}'";
        }

        $scriptSrc[] = "'unsafe-eval'";

        return self::buildPolicy($scriptSrc);
    }

    public static function admin(): string
    {
        return self::buildPolicy([
            "'self'",
            "'unsafe-inline'",
            "'unsafe-eval'",
        ]);
    }

    /**
     * @param  list<string>  $scriptSrc
     */
    private static function buildPolicy(array $scriptSrc): string
    {
        $styleSrc = ["'self'", "'unsafe-inline'"];
        $connectSrc = ["'self'"];

        $isHot = app()->environment('local') && Vite::isRunningHot();

        if ($isHot) {
            [$httpOrigin, $wsOrigin] = self::viteHotOrigins();

            if ($httpOrigin !== null) {
                $scriptSrc[] = $httpOrigin;
                $styleSrc[] = $httpOrigin;
                $connectSrc[] = $httpOrigin;
            }

            if ($wsOrigin !== null) {
                $connectSrc[] = $wsOrigin;
            }
        }

        $directives = [
            "default-src 'self'",
            "base-uri 'self'",
            "object-src 'none'",
            "frame-ancestors 'none'",
            "form-action 'self'",
            'script-src '.implode(' ', $scriptSrc),
            'style-src '.implode(' ', $styleSrc),
            "img-src 'self' data: blob:",
            "font-src 'self'",
            'connect-src '.implode(' ', $connectSrc),
            "manifest-src 'self'",
        ];

        if (app()->isProduction() && ! $isHot) {
            $directives[] = 'upgrade-insecure-requests';
        }

        return implode('; ', $directives);
    }

    /**
     * @return array{0: ?string, 1: ?string}
     */
    private static function viteHotOrigins(): array
    {
        $hotPath = public_path('hot');

        if (! is_file($hotPath)) {
            return [null, null];
        }

        $url = trim((string) file_get_contents($hotPath));
        $parts = parse_url($url);

        if (! is_array($parts) || ! isset($parts['scheme'], $parts['host'])) {
            return [null, null];
        }

        $port = isset($parts['port']) ? ':'.$parts['port'] : '';
        $httpOrigin = $parts['scheme'].'://'.$parts['host'].$port;
        $wsScheme = $parts['scheme'] === 'https' ? 'wss' : 'ws';
        $wsOrigin = $wsScheme.'://'.$parts['host'].$port;

        return [$httpOrigin, $wsOrigin];
    }
}
