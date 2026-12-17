<?php

declare(strict_types=1);

namespace App\Http\Middleware;

use App\Support\Shared\PublicStorage;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\BinaryFileResponse;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpFoundation\StreamedResponse;

/**
 * Enforces OWASP ASVS / Top-10 HTTP security headers, suppresses server/runtime version
 * fingerprinting, and prevents browser caching of authenticated PII & financial pages.
 */
class ApplySecurityHeaders
{
    public function handle(Request $request, Closure $next): Response
    {
        if (function_exists('header_remove')) {
            @header_remove('X-Powered-By');
            @header_remove('Server');
        }

        /** @var Response $response */
        $response = $next($request);

        foreach (['X-Powered-By', 'Server', 'X-AspNet-Version', 'X-AspNetMvc-Version'] as $fingerprintHeader) {
            $response->headers->remove($fingerprintHeader);
        }

        $storageOrigin = '';
        $diskUrl = (string) config('filesystems.disks.'.PublicStorage::diskName().'.url', '');
        if ($diskUrl !== '') {
            $parsed = parse_url($diskUrl);
            if (! empty($parsed['scheme']) && ! empty($parsed['host'])) {
                $storageOrigin = $parsed['scheme'].'://'.$parsed['host']
                    .(! empty($parsed['port']) ? ':'.$parsed['port'] : '');
            }
        }

        $storageSrc = trim($storageOrigin.' https://*.laravel.cloud https://*.r2.dev');

        $csp = implode('; ', [
            "default-src 'self'",
            "script-src 'self' 'unsafe-inline' https://js.paystack.co",
            "style-src 'self' 'unsafe-inline' https://fonts.bunny.net https://fonts.googleapis.com",
            "font-src 'self' data: https://fonts.bunny.net https://fonts.gstatic.com",
            "img-src 'self' data: blob: https://api.qrserver.com {$storageSrc}",
            "media-src 'self' data: blob: {$storageSrc}",
            "frame-src 'self' https://checkout.paystack.com https://standard.paystack.co https://*.hubtel.com {$storageSrc}",
            "connect-src 'self' https://api.paystack.co https://*.hubtel.com {$storageSrc}",
            "frame-ancestors 'self'",
            "base-uri 'self'",
            "form-action 'self' https://checkout.paystack.com https://standard.paystack.co https://*.hubtel.com",
            "object-src 'none'",
        ]);

        $response->headers->set('Content-Security-Policy', $csp, false);
        $response->headers->set('X-Frame-Options', 'SAMEORIGIN', false);
        $response->headers->set('X-Content-Type-Options', 'nosniff', false);
        $response->headers->set('Referrer-Policy', 'strict-origin-when-cross-origin', false);
        $permissionsPolicy = match (true) {
            $request->is('admin/rosary-studio*') => 'camera=(), microphone=(self), geolocation=()',
            $request->is('events/*') => 'camera=(self), microphone=(), geolocation=()',
            default => 'camera=(), microphone=(), geolocation=()',
        };
        $response->headers->set('Permissions-Policy', $permissionsPolicy, false);
        $response->headers->set('Cross-Origin-Opener-Policy', 'same-origin', false);
        $response->headers->set('Cross-Origin-Resource-Policy', 'same-origin', false);
        $response->headers->set('X-Permitted-Cross-Domain-Policies', 'none', false);

        $isAttachment = $response instanceof BinaryFileResponse
            || $response instanceof StreamedResponse
            || str_contains(strtolower((string) $response->headers->get('Content-Disposition', '')), 'attachment');

        if (! $isAttachment && ($request->user() !== null || $request->is('api/*', 'login', 'two-factor-challenge', 'forgot-password', 'reset-password/*', 'invitations/*'))) {
            $response->headers->set('Cache-Control', 'no-store, no-cache, must-revalidate, private');
            $response->headers->set('Pragma', 'no-cache');
        }

        if ($request->isSecure() || app()->isProduction()) {
            $response->headers->set(
                'Strict-Transport-Security',
                'max-age=31536000; includeSubDomains; preload',
                false
            );
        }

        return $response;
    }
}
