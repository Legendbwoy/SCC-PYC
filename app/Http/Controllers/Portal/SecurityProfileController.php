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
    public function show(Request $request): View
    {
        /** @var User $user */
        $user = $request->user();

        return view('portal.security-profile', [
            'user' => $user,
            'twoFactorEnabled' => ! empty($user->two_factor_secret),
            'twoFactorConfirmed' => $user->hasConfirmedAuthenticatorTwoFactor(),
            'pinTwoFactorEnabled' => $user->hasPinTwoFactor(),
            'pinLength' => (int) ($user->two_factor_pin_length ?? 6),
            'apiTokens' => $user->apiTokens()->whereNull('revoked_at')->where('expires_at', '>', now())->latest('id')->get(),
        ]);
    }

    public function enablePinTwoFactor(Request $request): RedirectResponse
    {
        /** @var User $user */
        $user = $request->user();

        $validated = $request->validate([
            'pin_length' => ['required', 'integer', 'in:4,6'],
            'pin' => ['required', 'string', 'regex:/^\d{4,6}$/', 'confirmed'],
        ]);

        $len = (int) $validated['pin_length'];
        $pin = (string) $validated['pin'];

        if (strlen($pin) !== $len) {
            return back()
                ->withErrors(['pin' => "Your Security PIN must be exactly {$len} digits."])
                ->withInput();
        }

        $user->update([
            'two_factor_pin_hash' => \Illuminate\Support\Facades\Hash::make($pin),
            'two_factor_pin_length' => $len,
            'two_factor_method' => $user->hasConfirmedAuthenticatorTwoFactor() ? 'both' : 'pin',
        ]);

        return back()->with('status', "{$len}-digit Security PIN Two-Factor Authentication is now active on your account.");
    }

    public function disablePinTwoFactor(Request $request): RedirectResponse
    {
        /** @var User $user */
        $user = $request->user();

        if ($user->requiresTwoFactor() && ! $user->hasConfirmedAuthenticatorTwoFactor()) {
            return back()->withErrors(['pin' => 'Executive accounts must keep at least one active 2FA method (Security PIN or Authenticator App).']);
        }

        $user->update([
            'two_factor_pin_hash' => null,
            'two_factor_pin_length' => null,
            'two_factor_method' => $user->hasConfirmedAuthenticatorTwoFactor() ? 'authenticator' : 'pin',
        ]);

        return back()->with('status', 'Security PIN Two-Factor Authentication has been disabled.');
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
