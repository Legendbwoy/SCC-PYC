<?php

declare(strict_types=1);

namespace App\Actions\Fortify;

use App\Models\User;
use Laravel\Fortify\Actions\RedirectIfTwoFactorAuthenticatable as BaseRedirect;

class RedirectIfTwoFactorAuthenticatable extends BaseRedirect
{
    /**
     * Handle the incoming request.
     *
     * @param  \Illuminate\Http\Request  $request
     * @param  callable  $next
     * @return mixed
     */
    public function handle($request, $next)
    {
        $user = $this->validateCredentials($request);

        if ($user instanceof User && ($user->hasPinTwoFactor() || $user->hasConfirmedAuthenticatorTwoFactor())) {
            return $this->twoFactorChallengeResponse($request, $user);
        }

        return $next($request);
    }
}
