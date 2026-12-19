<?php

declare(strict_types=1);

namespace App\Http\Controllers\Portal;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Modules\Notifications\Services\RecipientResolver;
use App\Support\Media\MediaManagementService;
use App\Support\Security\SmsTwoFactorService;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\UploadedFile;

class SecurityProfileController extends Controller
{
    public function show(Request $request, SmsTwoFactorService $smsTwoFactorService): View
    {
        /** @var User $user */
        $user = $request->user();
        $user->loadMissing('memberAccount.member');
        $resolvedPhone = $user->resolvedTwoFactorPhone();

        return view('portal.security-profile', [
            'user' => $user,
            'twoFactorEnabled' => ! empty($user->two_factor_secret),
            'twoFactorConfirmed' => $user->hasConfirmedAuthenticatorTwoFactor(),
            'smsTwoFactorEnabled' => $user->hasSmsTwoFactor(),
            'resolvedPhone' => $resolvedPhone,
            'maskedPhone' => $smsTwoFactorService->maskPhone($resolvedPhone),
            'apiTokens' => $user->apiTokens()->whereNull('revoked_at')->where('expires_at', '>', now())->latest('id')->get(),
        ]);
    }

    public function enableSmsTwoFactor(Request $request, RecipientResolver $recipientResolver): RedirectResponse
    {
        /** @var User $user */
        $user = $request->user();
        $user->loadMissing('memberAccount.member');

        $inputPhone = trim((string) $request->input('phone', ''));
        $targetPhone = $inputPhone !== '' ? $inputPhone : $user->resolvedTwoFactorPhone();

        if ($targetPhone === null || $targetPhone === '') {
            return back()->withErrors(['sms_2fa' => 'Please enter or maintain a valid phone number on your profile before enabling SMS OTP 2FA.']);
        }

        $normalized = $recipientResolver->normalizePhone($targetPhone);
        if ($normalized === null) {
            return back()->withErrors(['sms_2fa' => 'Please provide a valid Ghana or international phone number for SMS OTP.']);
        }

        $user->update([
            'phone' => $normalized,
            'sms_two_factor_enabled' => true,
            'two_factor_method' => $user->hasConfirmedAuthenticatorTwoFactor() ? 'both' : 'sms',
        ]);

        return back()->with('status', 'SMS OTP Two-Factor Authentication is now active on your registered phone number.');
    }

    public function disableSmsTwoFactor(Request $request): RedirectResponse
    {
        /** @var User $user */
        $user = $request->user();

        if ($user->requiresTwoFactor() && ! $user->hasConfirmedAuthenticatorTwoFactor()) {
            return back()->withErrors(['sms_2fa' => 'Executive accounts must keep at least one active 2FA method (SMS OTP or Authenticator App).']);
        }

        $user->update([
            'sms_two_factor_enabled' => false,
            'two_factor_method' => $user->hasConfirmedAuthenticatorTwoFactor() ? 'authenticator' : 'sms',
        ]);

        return back()->with('status', 'SMS OTP Two-Factor Authentication has been disabled.');
    }

    public function updateAvatar(Request $request, MediaManagementService $mediaService): RedirectResponse
    {
        $request->validate([
            'avatar' => ['required', 'image', 'mimes:jpg,jpeg,png,webp', 'max:5120'],
        ]);

        /** @var User $user */
        $user = $request->user();
        /** @var UploadedFile $file */
        $file = $request->file('avatar');

        $mediaService->updateUserAvatar($user, $file, $user);

        return back()->with('status', 'Your profile photo has been updated.');
    }

    public function removeAvatar(Request $request, MediaManagementService $mediaService): RedirectResponse
    {
        /** @var User $user */
        $user = $request->user();
        $mediaService->removeUserAvatar($user, $user);

        return back()->with('status', 'Your profile photo has been removed.');
    }
}
