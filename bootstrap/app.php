<?php

declare(strict_types=1);

use App\Http\Middleware\ApiBearerCsrfToken;
use App\Http\Middleware\ApplySecurityHeaders;
use App\Http\Middleware\AuthenticatePycApiToken;
use App\Http\Middleware\EnsureActiveUser;
use App\Http\Middleware\EnsureAdministratorTwoFactor;
use App\Http\Middleware\EnsurePasswordChanged;
use Illuminate\Database\QueryException;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Foundation\Http\Middleware\ValidateCsrfToken;
use Illuminate\Http\Request;
use Spatie\Permission\Middleware\PermissionMiddleware;
use Spatie\Permission\Middleware\RoleMiddleware;
use Spatie\Permission\Middleware\RoleOrPermissionMiddleware;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        api: __DIR__.'/../routes/api.php',
        apiPrefix: 'api/v1',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware): void {
        $middleware->append(ApplySecurityHeaders::class);
        $middleware->web(replace: [
            ValidateCsrfToken::class => ApiBearerCsrfToken::class,
        ]);

        $middleware->alias([
            'pyc.active' => EnsureActiveUser::class,
            'pyc.password-changed' => EnsurePasswordChanged::class,
            'pyc.2fa' => EnsureAdministratorTwoFactor::class,
            'role' => RoleMiddleware::class,
            'permission' => PermissionMiddleware::class,
            'role_or_permission' => RoleOrPermissionMiddleware::class,
            'pyc.api-auth' => AuthenticatePycApiToken::class,
        ]);
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        // Prevent raw SQL queries, schema names, or database details from ever leaking in HTTP responses (OWASP A02/A05)
        $exceptions->render(static function (QueryException $e, Request $request) {
            if ($request->is('api/*') || $request->expectsJson()) {
                return response()->json([
                    'success' => false,
                    'message' => 'A database processing error occurred.',
                ], 500);
            }

            if (app()->isProduction()) {
                abort(500, 'An unexpected error occurred while processing your request.');
            }

            return null;
        });
    })->create();
