<?php

declare(strict_types=1);

namespace App\Http\Middleware;

use App\Support\Csp\ContentSecurityPolicy;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Vite;
use Symfony\Component\HttpFoundation\Response;

final class SecurityHeaders
{
    /**
     * Handle an incoming request and attach OWASP-recommended security headers.
     */
    public function handle(Request $request, Closure $next): Response
    {
        $isAdmin = $this->isAdminContext($request);
        $nonce = null;

        if (! $isAdmin) {
            $nonce = Vite::useCspNonce();
        }

        /** @var Response $response */
        $response = $next($request);

        $csp = $isAdmin
            ? ContentSecurityPolicy::admin()
            : ContentSecurityPolicy::public($nonce);

        $response->headers->set('Content-Security-Policy', $csp);
        $response->headers->set('X-Frame-Options', 'DENY');
        $response->headers->set('X-Content-Type-Options', 'nosniff');
        $response->headers->set('Referrer-Policy', 'strict-origin-when-cross-origin');
        $response->headers->set(
            'Permissions-Policy',
            'camera=(), microphone=(), geolocation=(), payment=(), usb=(), browsing-topics=()'
        );
        $response->headers->set('Cross-Origin-Opener-Policy', 'same-origin');
        $response->headers->set('Cross-Origin-Resource-Policy', 'same-origin');
        $response->headers->remove('X-Powered-By');

        if (app()->isProduction() && $request->isSecure()) {
            $response->headers->set('Strict-Transport-Security', 'max-age=31536000; includeSubDomains');
        }

        return $response;
    }

    private function isAdminContext(Request $request): bool
    {
        if ($request->is('admin', 'admin/*')) {
            return true;
        }

        if ($request->is('livewire*')) {
            $refererPath = (string) parse_url((string) $request->headers->get('referer', ''), PHP_URL_PATH);

            return $refererPath === '/admin' || str_starts_with($refererPath, '/admin/');
        }

        return false;
    }
}
