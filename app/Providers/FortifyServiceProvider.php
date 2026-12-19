<?php

declare(strict_types=1);

namespace App\Providers;

use App\Actions\Fortify\RedirectIfTwoFactorAuthenticatable;
use App\Actions\Fortify\ResetUserPassword;
use App\Actions\Fortify\UpdateUserPassword;
use App\Actions\Fortify\UpdateUserProfileInformation;
use App\Models\User;
use App\Modules\Membership\Models\Member;
use App\Modules\Notifications\Services\RecipientResolver;
use App\Support\Security\SmsTwoFactorService;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\ServiceProvider;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Laravel\Fortify\Fortify;

class FortifyServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        //
    }

    public function boot(): void
    {
        Fortify::updateUserProfileInformationUsing(UpdateUserProfileInformation::class);
        Fortify::updateUserPasswordsUsing(UpdateUserPassword::class);
        Fortify::resetUserPasswordsUsing(ResetUserPassword::class);
        Fortify::redirectUserForTwoFactorAuthenticationUsing(RedirectIfTwoFactorAuthenticatable::class);

        Fortify::loginView(static fn () => view('auth.login'));
        Fortify::twoFactorChallengeView(static function (Request $request) {
            $userId = $request->session()->get('login.id');
            /** @var User|null $challengedUser */
            $challengedUser = $userId ? User::query()->with('memberAccount.member')->find($userId) : null;
            $smsService = app(SmsTwoFactorService::class);

            return view('auth.two-factor-challenge', [
                'hasSms' => $challengedUser?->hasSmsTwoFactor() ?? false,
                'hasAuthenticator' => $challengedUser?->hasConfirmedAuthenticatorTwoFactor() ?? false,
                'maskedPhone' => $smsService->maskPhone($challengedUser?->resolvedTwoFactorPhone()),
            ]);
        });
        Fortify::requestPasswordResetLinkView(static fn () => view('auth.forgot-password'));
        Fortify::resetPasswordView(static fn (Request $request) => view('auth.reset-password', ['request' => $request]));
        Fortify::confirmPasswordView(static fn () => view('auth.confirm-password'));

        Fortify::authenticateUsing(static function (Request $request): ?User {
            $identifier = trim((string) $request->input('email'));
            if ($identifier === '') {
                return null;
            }

            $lowerIdentifier = Str::lower($identifier);

            /** @var User|null $user */
            $user = User::query()->where('email', $lowerIdentifier)->first();

            if ($user === null) {
                $normalizedPhone = app(RecipientResolver::class)->normalizePhone($identifier);
                if ($normalizedPhone !== null) {
                    $user = User::query()->where('phone', $normalizedPhone)->first();
                }
            }

            if ($user === null) {
                $upperId = Str::upper($identifier);
                $member = Member::query()
                    ->with('account.user')
                    ->where('member_number', $upperId)
                    ->orWhere('legacy_youth_id', $upperId)
                    ->first();
                $user = $member?->account?->user;
            }

            if ($user === null || ! Hash::check((string) $request->input('password'), $user->password)) {
                return null;
            }

            if (! $user->isActive()) {
                throw ValidationException::withMessages([
                    Fortify::username() => ['This account is currently inactive or suspended. Please contact the PYC administrator.'],
                ]);
            }

            return $user;
        });

        RateLimiter::for('login', static function (Request $request): Limit {
            $throttleKey = Str::transliterate(Str::lower((string) $request->input(Fortify::username())).'|'.$request->ip());

            return Limit::perMinute(5)->by($throttleKey);
        });

        RateLimiter::for('two-factor', static function (Request $request): Limit {
            return Limit::perMinute(5)->by((string) ($request->session()->get('login.id') ?: $request->ip()));
        });

        RateLimiter::for('api', static function (Request $request): Limit {
            return Limit::perMinute(60)->by((string) ($request->user()?->getAuthIdentifier() ?: $request->ip()));
        });

        RateLimiter::for('notifications-test', static function (Request $request): Limit {
            return Limit::perMinute(10)->by((string) ($request->user()?->getAuthIdentifier() ?: $request->ip()));
        });

        RateLimiter::for('notifications-bulk', static function (Request $request): Limit {
            return Limit::perMinute(5)->by((string) ($request->user()?->getAuthIdentifier() ?: $request->ip()));
        });

        RateLimiter::for('payments-checkout', static function (Request $request): Limit {
            return Limit::perMinute(15)->by((string) ($request->user()?->getAuthIdentifier() ?: $request->ip()));
        });

        RateLimiter::for('webhooks', static function (Request $request): Limit {
            return Limit::perMinute(120)->by((string) $request->ip());
        });
    }
}
