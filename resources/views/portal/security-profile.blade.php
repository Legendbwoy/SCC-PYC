@component('layouts.app', [
    'title' => 'Security & Settings',
    'heading' => 'Account Settings & Two-Factor Authentication',
    'subheading' => 'Manage your profile information, strong password, and TOTP authenticator security.',
])
    @if($user->must_change_password)
        <div class="rounded-2xl bg-amber-50 border-2 border-amber-400 p-6 sm:p-7 shadow-sm space-y-4">
            <div class="flex items-start gap-3.5">
                <div class="h-10 w-10 rounded-xl bg-amber-500 text-white flex items-center justify-center shrink-0 font-extrabold">!</div>
                <div>
                    <h2 class="text-base sm:text-lg font-extrabold text-amber-950">Mandatory First-Login Password Change</h2>
                    <p class="mt-0.5 text-xs sm:text-sm text-amber-900">
                        Welcome to the St. Cecilia CYC Portal! You signed in using a temporary onboarding password. Please set your own personal password below (minimum 10 characters with uppercase, lowercase, numbers, and a symbol) to unlock your portal dashboard.
                    </p>
                </div>
            </div>

            @if($errors->updatePassword->any())
                <div class="rounded-xl bg-rose-50 border border-rose-200 px-4 py-3 text-xs text-rose-800">
                    <ul class="list-disc pl-5 space-y-1">
                        @foreach($errors->updatePassword->all() as $pwErr)
                            <li>{{ $pwErr }}</li>
                        @endforeach
                    </ul>
                </div>
            @endif

            <form method="POST" action="{{ route('user-password.update') }}" class="grid grid-cols-1 sm:grid-cols-3 gap-4 pt-2">
                @csrf
                @method('PUT')
                <div>
                    <label for="temp_current_password" class="block text-xs font-bold text-slate-800 mb-1">Temporary Password</label>
                    <input id="temp_current_password" name="current_password" type="password" required autocomplete="current-password" class="pyc-input bg-white">
                </div>
                <div>
                    <label for="temp_new_password" class="block text-xs font-bold text-slate-800 mb-1">New Personal Password</label>
                    <input id="temp_new_password" name="password" type="password" required autocomplete="new-password" class="pyc-input bg-white">
                </div>
                <div>
                    <label for="temp_password_confirmation" class="block text-xs font-bold text-slate-800 mb-1">Confirm New Password</label>
                    <input id="temp_password_confirmation" name="password_confirmation" type="password" required autocomplete="new-password" class="pyc-input bg-white">
                </div>
                <div class="sm:col-span-3">
                    <button type="submit" class="btn-pyc-primary px-6">
                        Save Personal Password &amp; Continue
                    </button>
                </div>
            </form>
        </div>
    @endif

    @if($user->isExecutiveOfficer())
        <div class="pyc-card p-6 sm:p-7 space-y-4">
        <div>
            <h2 class="text-lg font-extrabold text-slate-900">API access tokens</h2>
            <p class="mt-1 text-sm text-slate-600">Tokens inherit your account permissions, expire after 90 days, and are shown only once when created.</p>
        </div>
        @if(session('new_api_token'))
            <div class="p-4 rounded-2xl bg-amber-50 border border-amber-300 space-y-1.5">
                <p class="text-xs font-extrabold text-amber-950">Copy your new API token now — for security, only its SHA-256 hash is stored and it cannot be viewed again:</p>
                <code class="block p-2.5 rounded-xl bg-white border border-amber-200 font-mono text-xs text-slate-900 break-all select-all">{{ session('new_api_token') }}</code>
            </div>
        @endif
        <form method="POST" action="{{ route('profile.api-tokens.store') }}" class="flex flex-wrap items-end gap-3">
            @csrf
            <label class="min-w-64 flex-1 text-xs font-semibold text-slate-700">Token name
                <input name="name" required maxlength="100" class="pyc-input mt-1" placeholder="Reporting integration">
            </label>
            <button type="submit" class="btn-pyc-primary">Create API token</button>
        </form>
        <div class="divide-y divide-slate-100">
            @forelse($apiTokens as $token)
                <div class="flex flex-wrap items-center justify-between gap-3 py-3 text-sm">
                    <div><span class="font-semibold text-slate-900">{{ $token->name }}</span><span class="ml-3 text-slate-500">Expires {{ $token->expires_at->toDateString() }}</span></div>
                    <form method="POST"
                          action="{{ route('profile.api-tokens.destroy', $token) }}"
                          data-swal-confirm="Revoke API token '{{ $token->name }}'? Any integration using it will stop working immediately."
                          data-swal-title="Revoke API Token"
                          data-swal-confirm-text="Yes, Revoke Token"
                          data-swal-variant="danger">
                        @csrf
                        @method('DELETE')
                        <button class="text-xs font-bold text-rose-700 hover:underline">Revoke</button>
                    </form>
                </div>
            @empty
                <p class="py-3 text-sm text-slate-500">No active API tokens.</p>
            @endforelse
        </div>
    </div>
    @endif

    <!-- Two-Factor Authentication Card -->
    <div class="pyc-card p-6 sm:p-7 space-y-6">
        <div class="flex flex-wrap items-start justify-between gap-4">
            <div>
                <h2 class="text-lg font-extrabold text-slate-900">Two-Factor Authentication (Security PIN &amp; Authenticator App)</h2>
                <p class="mt-1 text-xs sm:text-sm text-slate-600">
                    @if($user->requiresTwoFactor())
                        Mandatory for all CYC executive and administrative officers. Set a 4-digit or 6-digit Security PIN, an Authenticator App, or both.
                    @else
                        Protect your CYC Member Portal account with a 4-digit or 6-digit Security PIN (recommended) or an Authenticator App.
                    @endif
                </p>
            </div>

            @if($pinTwoFactorEnabled || $twoFactorConfirmed)
                <span class="px-3 py-1 rounded-full bg-emerald-50 border border-emerald-200 text-emerald-800 text-xs font-bold">
                    @if($pinTwoFactorEnabled && $twoFactorConfirmed)
                        {{ $pinLength }}-Digit PIN + Authenticator Active
                    @elseif($pinTwoFactorEnabled)
                        {{ $pinLength }}-Digit Security PIN Active
                    @else
                        Authenticator Active
                    @endif
                </span>
            @elseif($twoFactorEnabled)
                <span class="px-3 py-1 rounded-full bg-amber-50 border border-amber-200 text-amber-800 text-xs font-bold">
                    Awaiting Code Confirmation
                </span>
            @else
                <span class="px-3 py-1 rounded-full bg-slate-100 text-slate-700 text-xs font-bold">
                    Not Enabled
                </span>
            @endif
        </div>

        <!-- Option 1 (Default / Recommended): 4-Digit or 6-Digit Security PIN -->
        <div class="rounded-2xl border {{ $pinTwoFactorEnabled ? 'border-emerald-200 bg-emerald-50/40' : 'border-sky-200 bg-sky-50/40' }} p-5 space-y-3">
            <div class="flex flex-wrap items-center justify-between gap-2">
                <div>
                    <div class="flex items-center gap-2">
                        <h3 class="text-sm font-extrabold text-[#0B2545]">1. 4-Digit or 6-Digit Security PIN (Default)</h3>
                        <span class="px-2 py-0.5 rounded-full bg-[#0F2D59] text-[#F5C542] text-[10px] font-extrabold uppercase">Recommended</span>
                    </div>
                    <p class="text-xs text-slate-600 mt-0.5">
                        Enter your personal numeric PIN during login &mdash; fast, works offline, and requires no external app.
                    </p>
                </div>
                @if($pinTwoFactorEnabled)
                    <span class="px-2.5 py-0.5 rounded-full bg-emerald-100 text-emerald-800 text-[11px] font-bold">{{ $pinLength }}-Digit PIN Active</span>
                @endif
            </div>

            @if($errors->has('pin') || $errors->has('pin_length'))
                <div class="rounded-xl bg-rose-50 border border-rose-200 px-3.5 py-2.5 text-xs text-rose-800">
                    {{ $errors->first('pin') ?: $errors->first('pin_length') }}
                </div>
            @endif

            <form method="POST" action="{{ route('profile.security.pin-2fa.enable') }}" class="grid grid-cols-1 sm:grid-cols-4 gap-3 items-end pt-1">
                @csrf
                <label class="text-xs font-semibold text-slate-700">
                    PIN Length
                    <select name="pin_length" id="pycPinLengthSelect" onchange="const ml = this.value; document.getElementById('pycPinInput').maxLength = ml; document.getElementById('pycPinConfirmInput').maxLength = ml;" class="pyc-input mt-1 bg-white">
                        <option value="4" @selected((int) old('pin_length', $pinLength) === 4)>4-Digit PIN</option>
                        <option value="6" @selected((int) old('pin_length', $pinLength) === 6)>6-Digit PIN</option>
                    </select>
                </label>
                <label class="text-xs font-semibold text-slate-700">
                    {{ $pinTwoFactorEnabled ? 'New Security PIN' : 'Security PIN' }}
                    <input id="pycPinInput" type="password" name="pin" inputmode="numeric" pattern="\d{4,6}" maxlength="{{ $pinLength === 4 ? 4 : 6 }}" placeholder="Enter PIN" required autocomplete="new-password" class="pyc-input mt-1 bg-white font-mono tracking-widest">
                </label>
                <label class="text-xs font-semibold text-slate-700">
                    Confirm PIN
                    <input id="pycPinConfirmInput" type="password" name="pin_confirmation" inputmode="numeric" pattern="\d{4,6}" maxlength="{{ $pinLength === 4 ? 4 : 6 }}" placeholder="Confirm PIN" required autocomplete="new-password" class="pyc-input mt-1 bg-white font-mono tracking-widest">
                </label>
                <button type="submit" class="btn-pyc-primary py-2.5 px-4 text-xs">
                    {{ $pinTwoFactorEnabled ? 'Update PIN' : 'Enable Security PIN' }}
                </button>
            </form>

            @if($pinTwoFactorEnabled)
                <form method="POST" action="{{ route('profile.security.pin-2fa.disable') }}" class="pt-1">
                    @csrf
                    <button type="submit" class="text-xs font-bold text-rose-700 hover:underline cursor-pointer">
                        Disable Security PIN
                    </button>
                </form>
            @endif
        </div>

        <!-- Option 2: Authenticator App (TOTP) -->
        <div class="rounded-2xl border border-slate-200 bg-slate-50/50 p-5 space-y-4">
            <div class="flex flex-wrap items-center justify-between gap-2">
                <div>
                    <h3 class="text-sm font-extrabold text-[#0B2545]">2. Authenticator App (Optional / Backup)</h3>
                    <p class="text-xs text-slate-600 mt-0.5">Google Authenticator, Microsoft Authenticator, Authy, or 1Password.</p>
                </div>
                @if($twoFactorConfirmed)
                    <span class="px-2.5 py-0.5 rounded-full bg-emerald-100 text-emerald-800 text-[11px] font-bold">Enabled</span>
                @endif
            </div>

        @if(! $twoFactorEnabled)
            <form method="POST" action="{{ url('/user/two-factor-authentication') }}">
                @csrf
                <button type="submit" class="btn-pyc-outline py-2 px-4 text-xs">
                    Set Up Authenticator App
                </button>
            </form>
        @else
            @if(! $twoFactorConfirmed)
                <div class="grid grid-cols-1 md:grid-cols-2 gap-6 pt-2">
                    <div class="p-5 rounded-2xl bg-slate-50 border border-slate-200 space-y-3">
                        <p class="text-sm font-bold text-slate-900">Step 1: Scan QR Code with your Authenticator App</p>
                        <div class="inline-block p-3 bg-white rounded-xl border border-slate-200">
                            {!! $user->twoFactorQrCodeSvg() !!}
                        </div>
                        <p class="text-xs text-slate-600">
                            Manual setup key:
                            <code class="font-mono font-bold text-[#0F2D59] select-all">{{ decrypt($user->two_factor_secret) }}</code>
                        </p>
                    </div>

                    <div class="p-5 rounded-2xl bg-slate-50 border border-slate-200 space-y-4">
                        <p class="text-sm font-bold text-slate-900">Step 2: Enter 6-Digit OTP Code to Confirm</p>
                        @if($errors->confirmTwoFactorAuthentication->any())
                            <div class="rounded-xl bg-rose-50 border border-rose-200 px-3.5 py-2.5 text-xs text-rose-800">
                                {{ $errors->confirmTwoFactorAuthentication->first() }}
                            </div>
                        @endif
                        <form method="POST" action="{{ url('/user/confirmed-two-factor-authentication') }}" class="space-y-3">
                            @csrf
                            <div>
                                <label for="code" class="block text-xs font-semibold text-slate-700 mb-1">6-digit verification code</label>
                                <input id="code" name="code" type="text" inputmode="numeric" required autocomplete="one-time-code"
                                       placeholder="123456"
                                       class="pyc-input bg-white font-mono tracking-widest">
                            </div>
                            <button type="submit" class="btn-pyc-primary">
                                Confirm &amp; Activate 2FA
                            </button>
                        </form>
                    </div>
                </div>
            @else
                <div class="p-5 rounded-2xl bg-slate-50 border border-slate-200 space-y-3">
                    <div class="flex flex-wrap items-center justify-between gap-2">
                        <p class="text-sm font-bold text-slate-900">Emergency Recovery Codes</p>
                        <form method="POST" action="{{ url('/user/two-factor-recovery-codes') }}">
                            @csrf
                            <button type="submit" class="text-xs font-bold text-[#1E549F] hover:underline cursor-pointer">
                                Regenerate &amp; Reveal Fresh Codes
                            </button>
                        </form>
                    </div>
                    @if(in_array(session('status'), ['recovery-codes-generated', 'two-factor-authentication-confirmed'], true))
                        <p class="text-xs text-amber-800 font-semibold">Save these single-use recovery codes in a password manager now. They are hidden on subsequent visits to protect your account:</p>
                        <div class="grid grid-cols-2 sm:grid-cols-4 gap-2 pt-1">
                            @foreach ((array) json_decode(decrypt($user->two_factor_recovery_codes), true) as $recoveryCode)
                                <code class="px-2.5 py-1.5 rounded-lg bg-white border border-slate-200 text-xs font-mono text-slate-800 text-center">
                                    {{ $recoveryCode }}
                                </code>
                            @endforeach
                        </div>
                    @else
                        <p class="text-xs text-slate-500">
                            Encrypted single-use recovery codes are active and hidden for your protection. Click <strong>Regenerate &amp; Reveal Fresh Codes</strong> above if you need a new set.
                        </p>
                    @endif
                </div>
            @endif

            <form method="POST" action="{{ url('/user/two-factor-authentication') }}" class="pt-2">
                @csrf
                @method('DELETE')
                <button type="submit" class="rounded-xl border border-rose-300 bg-rose-50 px-4 py-2 text-xs font-bold text-rose-700 hover:bg-rose-100 cursor-pointer">
                    Disable Authenticator App
                </button>
            </form>
        @endif
        </div>
    </div>

    <!-- Profile Avatar Photo Card -->
    <div class="pyc-card p-6 sm:p-7 flex flex-col sm:flex-row items-start sm:items-center justify-between gap-5">
        <div class="flex items-center gap-4">
            @if($user->avatarUrl())
                <img src="{{ $user->avatarUrl() }}" alt="{{ $user->name }}" class="h-16 w-16 rounded-2xl object-cover ring-2 ring-[#0F2D59]/15 shrink-0">
            @else
                <div class="h-16 w-16 rounded-2xl bg-gradient-to-br from-[#0F2D59] to-[#1E549F] text-white font-extrabold text-lg flex items-center justify-center shrink-0">
                    {{ strtoupper(substr($user->name, 0, 2)) }}
                </div>
            @endif
            <div>
                <h2 class="text-base font-extrabold text-slate-900">Profile Photo / Avatar</h2>
                <p class="text-xs text-slate-500 mt-0.5">Displayed in your portal top navigation bar (JPG, PNG, or WEBP up to 5 MB).</p>
            </div>
        </div>

        <div class="flex flex-wrap items-center gap-2.5">
            <form method="POST" action="{{ route('profile.avatar.update') }}" enctype="multipart/form-data" class="flex flex-wrap items-center gap-3">
                @csrf
                <div class="w-64">
                    <x-pyc-dropzone name="avatar"
                                    :required="true"
                                    label="Click or drag & drop avatar"
                                    hint="JPG, PNG, or WEBP"
                                    :compact="true" />
                </div>
                <button type="submit" class="btn-pyc-primary py-2 px-4 text-xs">Upload Photo</button>
            </form>
            @if($user->avatarUrl())
                <form method="POST"
                      action="{{ route('profile.avatar.destroy') }}"
                      data-swal-confirm="Remove your profile avatar photo?"
                      data-swal-title="Remove Profile Photo"
                      data-swal-confirm-text="Yes, Remove"
                      data-swal-variant="warning">
                    @csrf
                    @method('DELETE')
                    <button type="submit" class="rounded-xl border border-rose-200 px-3 py-2 text-xs font-bold text-rose-600 hover:bg-rose-50 cursor-pointer">Remove</button>
                </form>
            @endif
        </div>
    </div>

    <!-- Profile & Password Grid -->
    <div class="grid grid-cols-1 lg:grid-cols-2 gap-6">
        <div class="pyc-card p-6 sm:p-7">
            <h2 class="text-base font-extrabold text-slate-900 mb-4">Profile Details</h2>
            <form method="POST" action="{{ route('user-profile-information.update') }}" class="space-y-4">
                @csrf
                @method('PUT')
                <div>
                    <label for="name" class="block text-xs font-semibold text-slate-700 mb-1">Full Name</label>
                    <input id="name" name="name" type="text" value="{{ old('name', $user->name) }}" required class="pyc-input">
                </div>
                <div>
                    <label for="email" class="block text-xs font-semibold text-slate-700 mb-1">Email Address</label>
                    <input id="email" name="email" type="email" value="{{ old('email', $user->email) }}" required class="pyc-input">
                </div>
                <button type="submit" class="btn-pyc-primary">
                    Save Profile
                </button>
            </form>
        </div>

        <div class="pyc-card p-6 sm:p-7">
            <h2 class="text-base font-extrabold text-slate-900 mb-4">Change Password</h2>
            <form method="POST" action="{{ route('user-password.update') }}" class="space-y-4">
                @csrf
                @method('PUT')
                <div>
                    <label for="current_password" class="block text-xs font-semibold text-slate-700 mb-1">Current Password</label>
                    <input id="current_password" name="current_password" type="password" required autocomplete="current-password" class="pyc-input">
                </div>
                <div>
                    <label for="new_password" class="block text-xs font-semibold text-slate-700 mb-1">New Password (min 10 chars)</label>
                    <input id="new_password" name="password" type="password" required autocomplete="new-password" class="pyc-input">
                </div>
                <div>
                    <label for="password_confirmation" class="block text-xs font-semibold text-slate-700 mb-1">Confirm New Password</label>
                    <input id="password_confirmation" name="password_confirmation" type="password" required autocomplete="new-password" class="pyc-input">
                </div>
                <button type="submit" class="btn-pyc-primary">
                    Update Password
                </button>
            </form>
        </div>
    </div>
@endcomponent
