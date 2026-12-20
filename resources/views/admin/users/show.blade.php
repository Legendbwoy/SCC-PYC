@component('layouts.app', [
    'title' => $managedUser->name,
    'heading' => $managedUser->name,
    'subheading' => 'Full user account details, digital membership card, password management, and on-behalf profile editing.',
])
    @php
        $photoUrl = $managedUser->avatarUrl() ?: $member?->photoUrl();
        $nameParts = preg_split('/\s+/', trim((string) $managedUser->name)) ?: [];
        $initials = strtoupper(substr((string) ($nameParts[0] ?? 'U'), 0, 1).substr((string) ($nameParts[1] ?? ($nameParts[0] ?? '')), 0, 1));
        $memberGroups = $member?->groups ?? collect();
    @endphp

    <div class="flex flex-wrap items-center justify-between gap-3">
        <a href="{{ route('admin.users.index') }}" class="btn-pyc-outline py-1.5 px-3.5 text-xs">
            &larr; Back to Users &amp; Roles
        </a>
        <div class="flex flex-wrap items-center gap-2">
            @if($member)
                <a href="{{ route('membership.show', $member) }}" class="btn-pyc-outline py-1.5 px-3.5 text-xs">
                    Open Full Member Record &rarr;
                </a>
            @endif
            <a href="#pycAdminPasswordBox" class="btn-pyc-outline py-1.5 px-3.5 text-xs">
                Manage Password
            </a>
            <a href="#pycAdminEditUserBox" class="btn-pyc-primary py-1.5 px-3.5 text-xs">
                Edit User Details
            </a>
        </div>
    </div>

    @if(session('temp_password_flash'))
        @php $tp = session('temp_password_flash'); @endphp
        <div class="pyc-card p-4 bg-amber-50 border-amber-300 flex flex-wrap items-center justify-between gap-3">
            <div class="text-xs text-amber-950 space-y-0.5">
                <p class="font-extrabold">One-Time Temporary Password for {{ $tp['name'] }} ({{ $tp['email'] }})</p>
                <p class="text-amber-800">Share this directly (e.g. WhatsApp / in-person). They will be prompted to change it on next sign-in.</p>
            </div>
            <div class="flex items-center gap-2">
                <code id="pycTempPwValueShow" class="px-3 py-1.5 rounded-xl bg-white border border-amber-300 font-mono text-sm font-extrabold text-[#0F2D59] select-all">{{ $tp['password'] }}</code>
                <button type="button"
                        onclick="navigator.clipboard?.writeText(document.getElementById('pycTempPwValueShow').textContent); this.textContent='Copied!';"
                        class="rounded-xl bg-[#0F2D59] text-white px-3 py-1.5 text-xs font-bold cursor-pointer hover:bg-[#1E549F]">
                    Copy
                </button>
            </div>
        </div>
    @endif

    <!-- Top Row: Digital Membership Card + Account & Security Overview -->
    <div class="grid grid-cols-1 lg:grid-cols-12 gap-6 items-start">
        <div class="lg:col-span-6 space-y-2.5">
            <h2 class="text-sm font-extrabold text-slate-800 tracking-tight">Digital Membership Card</h2>
            <div class="pyc-digital-card p-6 sm:p-7">
                <div class="relative flex flex-col sm:flex-row items-center sm:items-stretch gap-6">
                    <div class="flex flex-col items-center justify-between gap-3 shrink-0">
                        <div class="h-28 w-28 rounded-full p-1 bg-gradient-to-br from-[#F5C542] to-amber-500/80 shadow-lg">
                            @if($photoUrl)
                                <img src="{{ $photoUrl }}" alt="{{ $managedUser->name }}" class="h-full w-full rounded-full object-cover">
                            @else
                                <div class="h-full w-full rounded-full bg-[#081F3F] flex items-center justify-center text-2xl font-extrabold text-[#F5C542]">
                                    {{ $initials }}
                                </div>
                            @endif
                        </div>
                        <span class="px-3.5 py-1 rounded-full bg-[#081F3F] border border-[#F5C542]/70 text-[11px] font-bold text-[#F5C542] capitalize shadow-xs">
                            {{ $member?->status ?? $managedUser->status }} {{ $member ? 'Member' : 'Account' }}
                        </span>
                    </div>

                    <div class="flex-1 min-w-0 space-y-3 text-center sm:text-left">
                        <div class="flex items-center justify-center sm:justify-start gap-2.5">
                            <x-pyc-logo variant="light" subtitle="Church Youth Council" size="sm" />
                        </div>

                        <div>
                            <p class="text-[11px] uppercase tracking-wider text-[#1E549F] font-extrabold">Official Member ID</p>
                            <p class="text-xl sm:text-2xl font-mono font-extrabold tracking-tight text-[#0B2545] mt-0.5">
                                {{ $member?->member_number ?? ('USR-'.str_pad((string) $managedUser->id, 4, '0', STR_PAD_LEFT)) }}
                            </p>
                            <p class="text-xs font-bold text-slate-700 mt-1 truncate">
                                {{ $member?->fullName() ?? $managedUser->name }}
                                <span class="text-slate-500 font-semibold">&bull; Joined {{ $member?->joined_at?->format('M Y') ?? ($managedUser->created_at?->format('M Y') ?? 'Active') }}</span>
                            </p>
                        </div>

                        <div class="flex flex-wrap justify-center sm:justify-start gap-1.5 pt-0.5">
                            @forelse($memberGroups->take(2) as $grp)
                                <span class="px-2.5 py-0.5 rounded-full bg-[#0B2545]/90 border border-[#F5C542]/40 text-[11px] font-semibold text-white">
                                    {{ $grp->name }}
                                </span>
                            @empty
                                <span class="px-2.5 py-0.5 rounded-full bg-[#0B2545]/90 border border-[#F5C542]/40 text-[11px] font-semibold text-white">
                                    {{ $managedUser->primaryRoleName() }}
                                </span>
                            @endforelse
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <div class="lg:col-span-6 space-y-2.5">
            <h2 class="text-sm font-extrabold text-slate-800 tracking-tight">Account &amp; Security Overview</h2>
            <div class="pyc-card p-5 space-y-3 text-xs">
                <div class="grid grid-cols-2 gap-3">
                    <div class="rounded-xl bg-slate-50/80 border border-slate-100 p-3">
                        <p class="text-[10px] font-bold uppercase text-slate-400">Role</p>
                        <p class="mt-0.5 font-extrabold text-[#0B2545]">{{ $managedUser->primaryRoleName() }}</p>
                    </div>
                    <div class="rounded-xl bg-slate-50/80 border border-slate-100 p-3">
                        <p class="text-[10px] font-bold uppercase text-slate-400">Account Status</p>
                        <p class="mt-0.5 font-extrabold capitalize {{ $managedUser->status === 'active' ? 'text-emerald-700' : 'text-rose-700' }}">{{ $managedUser->status }}</p>
                    </div>
                    <div class="rounded-xl bg-slate-50/80 border border-slate-100 p-3">
                        <p class="text-[10px] font-bold uppercase text-slate-400">2FA / Security PIN</p>
                        <p class="mt-0.5 font-extrabold {{ $managedUser->hasConfirmedTwoFactorAuthentication() ? 'text-emerald-700' : 'text-amber-700' }}">
                            @if($managedUser->hasPinTwoFactor() && $managedUser->hasConfirmedAuthenticatorTwoFactor())
                                {{ $managedUser->two_factor_pin_length }}-Digit PIN + App
                            @elseif($managedUser->hasPinTwoFactor())
                                {{ $managedUser->two_factor_pin_length }}-Digit Security PIN
                            @elseif($managedUser->hasConfirmedAuthenticatorTwoFactor())
                                Authenticator App
                            @else
                                Unconfirmed
                            @endif
                        </p>
                    </div>
                    <div class="rounded-xl bg-slate-50/80 border border-slate-100 p-3">
                        <p class="text-[10px] font-bold uppercase text-slate-400">Last Sign-In</p>
                        <p class="mt-0.5 font-bold text-slate-800">{{ $managedUser->last_login_at?->timezone('Africa/Accra')->format('d M Y, H:i') ?? 'Never logged in' }}</p>
                    </div>
                </div>
                <div class="divide-y divide-slate-100 pt-1">
                    <div class="py-1.5 flex justify-between gap-2"><span class="text-slate-500">Email</span><span class="font-semibold text-slate-900">{{ $managedUser->email }}</span></div>
                    <div class="py-1.5 flex justify-between gap-2"><span class="text-slate-500">Phone</span><span class="font-mono font-semibold text-slate-900">{{ $managedUser->phone ?: ($member?->phone ?: '—') }}</span></div>
                    <div class="py-1.5 flex justify-between gap-2"><span class="text-slate-500">Password State</span><span class="font-bold {{ $managedUser->must_change_password ? 'text-amber-700' : 'text-emerald-700' }}">{{ $managedUser->must_change_password ? 'Temporary Password Pending' : 'Personalized' }}</span></div>
                </div>
            </div>
        </div>
    </div>

    <!-- Manage User Password -->
    <div id="pycAdminPasswordBox" class="pyc-card p-6 space-y-4">
        <div>
            <h2 class="text-base font-extrabold text-slate-900">Manage User Password</h2>
            <p class="text-xs text-slate-500 mt-0.5">Issue an auto-generated temporary password or set a specific one. The user will be required to set a personal password on next login.</p>
        </div>

        <div class="flex flex-wrap items-end gap-3">
            <form method="POST" action="{{ route('admin.users.reset-password', $managedUser) }}" class="flex flex-wrap items-end gap-3 flex-1">
                @csrf
                <label class="flex-1 min-w-[220px] text-xs font-semibold text-slate-700">
                    Custom Temporary Password (leave blank to auto-generate)
                    <input type="text" name="new_password" minlength="10" placeholder="Optional custom password (min 10 chars)" class="pyc-input mt-1 font-mono bg-white">
                </label>
                <button type="submit" class="btn-pyc-primary py-2.5 px-5 text-xs">
                    Reset / Issue Temporary Password
                </button>
            </form>
        </div>

        <div class="pt-4 border-t border-slate-100 flex flex-wrap items-center justify-between gap-3">
            <div>
                <h3 class="text-sm font-extrabold text-slate-900">Two-Factor Authentication (2FA)</h3>
                <p class="text-xs text-slate-500 mt-0.5">
                    Status:
                    @if($managedUser->hasConfirmedAuthenticatorTwoFactor())
                        <span class="font-bold text-emerald-700">Authenticator App Active</span>
                    @elseif($managedUser->hasPinTwoFactor())
                        <span class="font-bold text-emerald-700">{{ $managedUser->two_factor_pin_length }}-Digit Security PIN Active</span>
                    @elseif(! empty($managedUser->two_factor_secret))
                        <span class="font-bold text-amber-700">Pending Setup</span>
                    @else
                        <span class="font-semibold text-slate-500">Not Configured</span>
                    @endif
                </p>
            </div>
            @if($managedUser->hasConfirmedTwoFactorAuthentication() || ! empty($managedUser->two_factor_secret) || ! empty($managedUser->two_factor_pin_hash) || $managedUser->sms_two_factor_enabled)
                <form method="POST"
                      action="{{ route('admin.users.reset-two-factor', $managedUser) }}"
                      data-swal-confirm="Nullify and reset all 2FA settings (Authenticator, PIN &amp; Recovery Codes) for {{ $managedUser->name }}?"
                      data-swal-title="Reset User 2FA"
                      data-swal-confirm-text="Yes, Nullify 2FA"
                      data-swal-variant="danger">
                    @csrf
                    <button type="submit" class="inline-flex items-center gap-1.5 rounded-xl bg-rose-600 px-4 py-2 text-xs font-bold text-white hover:bg-rose-700 cursor-pointer">
                        <x-pyc-icon name="shield" class="h-3.5 w-3.5" />
                        <span>Reset / Nullify 2FA</span>
                    </button>
                </form>
            @endif
        </div>
    </div>

    <!-- Edit User & Member Details on Their Behalf -->
    <div id="pycAdminEditUserBox" class="pyc-card p-6 space-y-5">
        <div>
            <h2 class="text-base font-extrabold text-slate-900">Edit User &amp; Member Details</h2>
            <p class="text-xs text-slate-500 mt-0.5">Update account credentials, role, status, portrait photo, and member details on behalf of {{ $managedUser->name }}.</p>
        </div>

        <form method="POST" action="{{ route('admin.users.update-details', $managedUser) }}" enctype="multipart/form-data" class="space-y-4">
            @csrf
            @method('PATCH')

            <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-4">
                <div>
                    <label class="block text-xs font-semibold text-slate-700 mb-1">Display Name *</label>
                    <input type="text" name="name" required value="{{ old('name', $managedUser->name) }}" class="pyc-input">
                </div>
                <div>
                    <label class="block text-xs font-semibold text-slate-700 mb-1">Email *</label>
                    <input type="email" name="email" required value="{{ old('email', $managedUser->email) }}" class="pyc-input">
                </div>
                <div>
                    <label class="block text-xs font-semibold text-slate-700 mb-1">Phone</label>
                    <input type="text" name="phone" value="{{ old('phone', $managedUser->phone ?: $member?->phone) }}" class="pyc-input font-mono">
                </div>
                <div>
                    <label class="block text-xs font-semibold text-slate-700 mb-1">Portal Role *</label>
                    <select name="role" class="pyc-input bg-white">
                        @foreach($roles as $role)
                            <option value="{{ $role->name }}" @selected($managedUser->hasRole($role->name))>{{ $role->name }}</option>
                        @endforeach
                    </select>
                </div>
                <div>
                    <label class="block text-xs font-semibold text-slate-700 mb-1">Account Status *</label>
                    <select name="status" class="pyc-input bg-white">
                        <option value="active" @selected($managedUser->status === 'active')>Active</option>
                        <option value="suspended" @selected($managedUser->status === 'suspended')>Suspended</option>
                    </select>
                </div>
                <div>
                    <label class="block text-xs font-semibold text-slate-700 mb-1">Update Profile Photo</label>
                    <input type="file" name="photo" accept="image/jpeg,image/png,image/webp" class="pyc-input py-1.5 text-xs bg-white">
                </div>

                @if($member)
                    <div>
                        <label class="block text-xs font-semibold text-slate-700 mb-1">First Name</label>
                        <input type="text" name="first_name" value="{{ old('first_name', $member->first_name) }}" class="pyc-input">
                    </div>
                    <div>
                        <label class="block text-xs font-semibold text-slate-700 mb-1">Middle Name</label>
                        <input type="text" name="middle_name" value="{{ old('middle_name', $member->middle_name) }}" class="pyc-input">
                    </div>
                    <div>
                        <label class="block text-xs font-semibold text-slate-700 mb-1">Last Name</label>
                        <input type="text" name="last_name" value="{{ old('last_name', $member->last_name) }}" class="pyc-input">
                    </div>
                    <div>
                        <label class="block text-xs font-semibold text-slate-700 mb-1">Gender</label>
                        <select name="gender" class="pyc-input bg-white">
                            <option value="">— Select —</option>
                            <option value="male" @selected(strtolower((string) $member->gender) === 'male')>Male</option>
                            <option value="female" @selected(strtolower((string) $member->gender) === 'female')>Female</option>
                        </select>
                    </div>
                    <div>
                        <label class="block text-xs font-semibold text-slate-700 mb-1">Marital Status</label>
                        <select name="marital_status" class="pyc-input bg-white">
                            <option value="">— Select —</option>
                            <option value="single" @selected(strtolower((string) $member->marital_status) === 'single')>Single</option>
                            <option value="married" @selected(strtolower((string) $member->marital_status) === 'married')>Married</option>
                            <option value="religious" @selected(strtolower((string) $member->marital_status) === 'religious')>Religious</option>
                            <option value="widowed" @selected(strtolower((string) $member->marital_status) === 'widowed')>Widowed</option>
                        </select>
                    </div>
                    <div>
                        <label class="block text-xs font-semibold text-slate-700 mb-1">Employment / Status</label>
                        @php $empOpts = \App\Support\Membership\MemberFieldOptions::employmentStatuses(); @endphp
                        <select name="employment_status" class="pyc-input bg-white">
                            <option value="">— Select —</option>
                            @foreach($empOpts as $k => $lbl)
                                <option value="{{ $k }}" @selected(strtolower((string) $member->employment_status) === $k || $member->employment_status === $lbl)>{{ $lbl }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div>
                        <label class="block text-xs font-semibold text-slate-700 mb-1">Occupation / Field</label>
                        @php $occOpts = \App\Support\Membership\MemberFieldOptions::occupationCategories(); @endphp
                        <select name="occupation" class="pyc-input bg-white">
                            <option value="">— Select —</option>
                            @foreach($occOpts as $opt)
                                <option value="{{ $opt }}" @selected($member->occupation === $opt)>{{ $opt }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div>
                        <label class="block text-xs font-semibold text-slate-700 mb-1">Institution / Workplace</label>
                        <input type="text" name="institution_or_workplace" value="{{ old('institution_or_workplace', $member->institution_or_workplace) }}" class="pyc-input">
                    </div>
                    <div>
                        <label class="block text-xs font-semibold text-slate-700 mb-1">Residential Address</label>
                        <input type="text" name="address" value="{{ old('address', $member->address) }}" class="pyc-input">
                    </div>
                    <div>
                        <label class="block text-xs font-semibold text-slate-700 mb-1">WhatsApp Number</label>
                        <input type="text" name="whatsapp_phone" value="{{ old('whatsapp_phone', $member->whatsapp_phone) }}" class="pyc-input font-mono">
                    </div>
                    <div>
                        <label class="block text-xs font-semibold text-slate-700 mb-1">Emergency Contact Name</label>
                        <input type="text" name="emergency_contact_name" value="{{ old('emergency_contact_name', $member->emergency_contact_name) }}" class="pyc-input">
                    </div>
                    <div>
                        <label class="block text-xs font-semibold text-slate-700 mb-1">Emergency Contact Phone</label>
                        <input type="text" name="emergency_contact_phone" value="{{ old('emergency_contact_phone', $member->emergency_contact_phone) }}" class="pyc-input font-mono">
                    </div>
                @endif
            </div>

            <div class="pt-2">
                <button type="submit" class="btn-pyc-primary px-6 py-2.5 text-xs">
                    Save All Changes
                </button>
            </div>
        </form>
    </div>
@endcomponent
