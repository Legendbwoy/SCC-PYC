<?php

declare(strict_types=1);

namespace App\Http\Middleware;

use App\Models\PycApiToken;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;

class AuthenticatePycApiToken
{
    public function handle(Request $request, Closure $next): Response
    {
        $bearer = trim((string) $request->bearerToken());
        if ($bearer !== '') {
            $token = PycApiToken::query()
                ->where('token_hash', hash('sha256', $bearer))
                ->whereNull('revoked_at')
                ->where('expires_at', '>', now())
                ->with('user')
                ->first();

            if ($token === null || ! $token->user?->isActive()) {
                return response()->json(['success' => false, 'message' => 'Invalid or expired API token.'], 401);
            }

            $token->forceFill(['last_used_at' => now()])->save();
            Auth::shouldUse('web');
            Auth::guard('web')->setUser($token->user);
            $request->setUserResolver(static fn () => $token->user);
        } elseif (! $request->user()) {
            return response()->json(['success' => false, 'message' => 'Authentication is required.'], 401);
        }

        return $next($request);
    }
}
