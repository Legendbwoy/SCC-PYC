<?php

declare(strict_types=1);

namespace App\Http\Middleware;

use Closure;
use Illuminate\Foundation\Http\Middleware\ValidateCsrfToken;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/** Browser sessions retain CSRF protection; bearer-authenticated API calls do not use cookies. */
class ApiBearerCsrfToken extends ValidateCsrfToken
{
    public function handle($request, Closure $next): Response
    {
        if ($request instanceof Request && $request->bearerToken() !== null) {
            return $next($request);
        }

        return parent::handle($request, $next);
    }
}
