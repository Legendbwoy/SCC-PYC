<?php

declare(strict_types=1);

namespace App\Actions\Fortify;

use App\Models\User;
use App\Support\Security\SmsTwoFactorService;
use Illuminate\Http\Request;
use Laravel\Fortify\Actions\RedirectIfTwoFactorAuthenticatable as BaseRedirect;
use Laravel\Fortify\Events\TwoFactorAuthenticationChallenged;

class RedirectIfTwoFactorAuthenticatable
{
    public function __construct(
        private readonly BaseRedirect $baseRedirect,
        private readonly SmsTwoFactorService $smsTwoFactorService,
    ) {}

    public function handle(Request $request, callable $next): mixed
    {
        $user = $this->baseRedirect->validateCredentials($request);

        if ($user instanceof User && ($user->hasSmsTwoFactor() || $user->hasConfirmedAuthenticatorTwoFactor())) {
            $request->session()->put([
                'login.id' => $user->getKey(),
                'login.remember' => $request->boolean('remember'),
            ]);

            if ($user->hasSmsTwoFactor()) {
                $this->smsTwoFactorService->sendOtp($user);
            }

            TwoFactorAuthenticationChallenged::dispatch($user);

            return $request->wantsJson()
                ? response()->json(['two_factor' => true])
                : redirect()->route('two-factor.login');
        }

        return $next($request);
    }
}
