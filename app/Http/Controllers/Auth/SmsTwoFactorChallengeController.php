<?php

declare(strict_types=1);

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Support\Security\SmsTwoFactorService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\ValidationException;
use Laravel\Fortify\Http\Controllers\TwoFactorAuthenticatedSessionController;
use Laravel\Fortify\Http\Requests\TwoFactorLoginRequest;

class SmsTwoFactorChallengeController extends Controller
{
    public function verify(
        TwoFactorLoginRequest $request,
        SmsTwoFactorService $smsTwoFactorService,
        TwoFactorAuthenticatedSessionController $fortifyController,
    ): mixed {
        $userId = $request->session()->get('login.id');
        /** @var User|null $user */
        $user = $userId ? User::query()->with('memberAccount.member')->find($userId) : null;

        $code = trim((string) $request->input('code', ''));
        $recovery = trim((string) $request->input('recovery_code', ''));

        if ($user !== null && $code !== '' && $recovery === '' && $user->hasSmsTwoFactor()) {
            if ($smsTwoFactorService->verifyOtp($user, $code)) {
                $remember = (bool) $request->session()->pull('login.remember', false);
                $request->session()->forget('login.id');

                Auth::login($user, $remember);
                $request->session()->regenerate();

                return redirect()->intended(config('fortify.home', '/dashboard'));
            }

            if (! $user->hasConfirmedAuthenticatorTwoFactor()) {
                throw ValidationException::withMessages([
                    'code' => ['The SMS verification code you entered is invalid or has expired.'],
                ]);
            }
        }

        return $fortifyController->store($request);
    }

    public function resend(Request $request, SmsTwoFactorService $smsTwoFactorService): RedirectResponse
    {
        $userId = $request->session()->get('login.id');
        /** @var User|null $user */
        $user = $userId ? User::query()->with('memberAccount.member')->find($userId) : null;

        if ($user === null || ! $user->hasSmsTwoFactor()) {
            return redirect()->route('login');
        }

        $sent = $smsTwoFactorService->sendOtp($user);

        return back()->with(
            $sent ? 'status' : 'warning',
            $sent
                ? 'A new 6-digit verification code has been sent to your registered phone number.'
                : 'Could not send SMS right now. Please check your phone number or use your authenticator/recovery code.'
        );
    }
}
