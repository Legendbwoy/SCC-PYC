<?php

declare(strict_types=1);

namespace App\Actions\Fortify;

use App\Models\User;
use App\Support\Audit\AuditLogger;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\ValidationException;
use Laravel\Fortify\Contracts\UpdatesUserPasswords;

class UpdateUserPassword implements UpdatesUserPasswords
{
    use PasswordValidationRules;

    public function __construct(
        private readonly AuditLogger $auditLogger,
    ) {}

    /**
     * Validate and update the user's password.
     *
     * @param  array<string, string>  $input
     *
     * @throws ValidationException
     */
    public function update(User $user, array $input): void
    {
        $passwordRules = $this->passwordRules();
        $passwordRules[] = 'different:current_password';

        Validator::make($input, [
            'current_password' => ['required', 'string', 'current_password:web'],
            'password' => $passwordRules,
        ], [
            'current_password.current_password' => __('The provided password does not match your current password.'),
            'password.different' => __('Your new personal password must be different from your temporary or current password.'),
        ])->validateWithBag('updatePassword');

        $wasTemporary = (bool) $user->must_change_password;

        $user->forceFill([
            'password' => Hash::make($input['password']),
            'must_change_password' => false,
        ])->save();

        $this->auditLogger->log(
            event: 'security.password_changed',
            category: 'security',
            description: $wasTemporary
                ? "Completed mandatory first-login password change for [{$user->email}]."
                : "Updated account password for [{$user->email}].",
            auditable: $user,
            actor: $user,
        );
    }
}
