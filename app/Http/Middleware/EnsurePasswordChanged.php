<?php

declare(strict_types=1);

namespace App\Http\Middleware;

use App\Models\User;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Forces newly onboarded members and provisioned users with temporary passwords
 * (must_change_password = true) to set a personal password on first sign-in.
 */
class EnsurePasswordChanged
{
    /**
     * @var list<string>
     */
    private const EXEMPT_ROUTE_PATTERNS = [
        'profile.security*',
        'user-password.*',
        'two-factor.*',
        'password.confirm*',
        'logout',
    ];

    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();

        if (! $user instanceof User || ! $user->must_change_password) {
            return $next($request);
        }

        foreach (self::EXEMPT_ROUTE_PATTERNS as $pattern) {
            if ($request->routeIs($pattern)) {
                return $next($request);
            }
        }

        if ($request->expectsJson() || $request->is('api/*')) {
            return response()->json([
                'success' => false,
                'message' => 'Mandatory password change required on first login before accessing the portal.',
            ], 403);
        }

        return redirect()
            ->route('profile.security')
            ->with('warning', 'Mandatory Security Step: Please change your temporary onboarding password to a personal password before accessing the portal.');
    }
}
