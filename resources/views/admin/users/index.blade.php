@component('layouts.app', [
    'title' => 'Users & Roles',
    'heading' => 'User & Officer Role Administration',
    'subheading' => 'Provision council officers and manage role assignments. Financial maker-checker rules remain strictly enforced.',
])
    @php
        $pendingMemberUpdatesCount = \App\Modules\Membership\Models\MemberProfileChangeRequest::query()->where('status', 'pending')->count();
    @endphp
    <div class="pyc-card px-5 py-3.5 flex flex-wrap items-center justify-between gap-3">
        <div class="flex items-center gap-2.5 text-xs text-slate-700">
            <span class="inline-flex h-6 w-6 shrink-0 items-center justify-center rounded-full bg-amber-50 border border-amber-200 text-amber-600 font-bold">i</span>
            <span>
                <strong class="text-[#0B2545]">Member Onboarding Profile Update Requests:</strong>
                {{ $pendingMemberUpdatesCount }} member-submitted update(s) awaiting Admin / Secretary approval.
            </span>
        </div>
        <a href="{{ route('membership.change-requests') }}" class="inline-flex items-center gap-1.5 rounded-xl border border-slate-200 bg-white px-4 py-1.5 text-xs font-bold text-[#0B2545] hover:bg-slate-50 transition shadow-2xs">
            Review Profile Update Requests ({{ $pendingMemberUpdatesCount }}) &rarr;
        </a>
    </div>

    @if(session('temp_password_flash'))
        @php $tp = session('temp_password_flash'); @endphp
        <div class="pyc-card p-4 bg-amber-50 border-amber-300 flex flex-wrap items-center justify-between gap-3">
            <div class="text-xs text-amber-950 space-y-0.5">
                <p class="font-extrabold">One-Time Temporary Password for {{ $tp['name'] }} ({{ $tp['email'] }})</p>
                <p class="text-amber-800">Share this directly (e.g. WhatsApp / in-person) when SMS/Email gateways are offline. They must change it upon login.</p>
            </div>
            <div class="flex items-center gap-2">
                <code id="pycTempPwValue" class="px-3 py-1.5 rounded-xl bg-white border border-amber-300 font-mono text-sm font-extrabold text-[#0F2D59] select-all">{{ $tp['password'] }}</code>
                <button type="button"
                        onclick="navigator.clipboard?.writeText(document.getElementById('pycTempPwValue').textContent); this.textContent='Copied!';"
                        class="rounded-xl bg-[#0F2D59] text-white px-3 py-1.5 text-xs font-bold cursor-pointer hover:bg-[#1E549F]">
                    Copy
                </button>
            </div>
        </div>
    @endif

    @php
        $activeUserTab = ($errors->hasAny(['name', 'email', 'phone', 'role', 'password']) || request('tab') === 'provision')
            ? 'provision'
            : 'accounts';
        $hasActiveFilters = ($filters['q'] ?? '') !== ''
            || ($filters['role'] ?? '') !== ''
            || ($filters['society'] ?? '') !== ''
            || ($filters['status'] ?? '') !== ''
            || ($filters['password_status'] ?? '') !== ''
            || ($filters['login_status'] ?? '') !== '';
    @endphp

    <!-- Admin Governance Sub-Navigation Tabs -->
    <div class="flex flex-wrap items-center justify-between gap-3 border-b border-slate-200 pb-3">
        <div class="flex flex-wrap items-center gap-2">
            <button type="button"
                    id="pycUserTabBtn-accounts"
                    onclick="window.pycSwitchUserTab('accounts')"
                    class="px-4 py-2 rounded-xl text-xs font-bold transition cursor-pointer {{ $activeUserTab === 'accounts' ? 'bg-[#0F2D59] text-white shadow-xs' : 'bg-white text-slate-600 border border-slate-200 hover:bg-slate-50' }}">
                Registered Portal Accounts ({{ $users->total() }})
            </button>
            <button type="button"
                    id="pycUserTabBtn-provision"
                    onclick="window.pycSwitchUserTab('provision')"
                    class="px-4 py-2 rounded-xl text-xs font-bold transition cursor-pointer {{ $activeUserTab === 'provision' ? 'bg-[#0F2D59] text-white shadow-xs' : 'bg-white text-slate-600 border border-slate-200 hover:bg-slate-50' }}">
                + Provision Council Account
            </button>
            <a href="{{ route('admin.roles.index') }}"
               class="px-4 py-2 rounded-xl text-xs font-bold transition bg-white text-slate-600 border border-slate-200 hover:bg-slate-50">
                Roles &amp; Permissions ({{ $roles->count() }})
            </a>
        </div>

        <a href="{{ route('admin.users.index', ['login_status' => 'logged_in']) }}"
           class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-full bg-emerald-50 border border-emerald-200 text-[11px] font-bold text-emerald-800 hover:bg-emerald-100 transition">
            <span>Signed In Before: {{ number_format($loggedInCount ?? 0) }}</span>
        </a>
    </div>

    <!-- Tab 1: Full-Page Registered Portal Accounts -->
    <div id="pycUserTab-accounts" class="{{ $activeUserTab === 'accounts' ? '' : 'hidden' }}">
        <div class="pyc-card overflow-hidden">
            <div class="px-6 py-4 border-b border-slate-100 space-y-3">
                <div class="flex flex-wrap items-center justify-between gap-2">
                    <h2 class="text-base font-extrabold text-slate-900">Registered Portal Accounts ({{ $users->total() }})</h2>
                    @if($hasActiveFilters)
                        <a href="{{ route('admin.users.index') }}" class="text-xs font-semibold text-slate-500 hover:text-slate-800">Reset Filters</a>
                    @endif
                </div>
                <form method="GET" action="{{ route('admin.users.index') }}" class="flex flex-wrap items-center gap-2.5 text-xs">
                    <div class="relative flex-1 min-w-[220px]">
                        <span class="pointer-events-none absolute inset-y-0 left-3 flex items-center text-slate-400">
                            <x-pyc-icon name="search" class="h-3.5 w-3.5" />
                        </span>
                        <input type="text" name="q" value="{{ $filters['q'] ?? '' }}" placeholder="Search name, email, or phone..."
                               class="pyc-input pl-8 py-1.5 text-xs bg-white">
                    </div>
                    <select name="society" class="pyc-input w-auto py-1.5 text-xs bg-white">
                        <option value="">All Societies</option>
                        @foreach($societies as $soc)
                            <option value="{{ $soc->id }}" @selected(($filters['society'] ?? '') === (string) $soc->id)>{{ $soc->name }}</option>
                        @endforeach
                    </select>
                    <select name="role" class="pyc-input w-auto py-1.5 text-xs bg-white">
                        <option value="">All Roles</option>
                        @foreach($roles as $r)
                            <option value="{{ $r->name }}" @selected(($filters['role'] ?? '') === $r->name)>{{ $r->name }}</option>
                        @endforeach
                    </select>
                    <select name="status" class="pyc-input w-auto py-1.5 text-xs bg-white">
                        <option value="">All Statuses</option>
                        <option value="active" @selected(($filters['status'] ?? '') === 'active')>Active</option>
                        <option value="suspended" @selected(($filters['status'] ?? '') === 'suspended')>Suspended</option>
                    </select>
                    <select name="password_status" class="pyc-input w-auto py-1.5 text-xs bg-white">
                        <option value="">All Passwords</option>
                        <option value="temp" @selected(($filters['password_status'] ?? '') === 'temp')>Temp Password Pending</option>
                        <option value="personalized" @selected(($filters['password_status'] ?? '') === 'personalized')>Personalized</option>
                    </select>
                    <select name="login_status" class="pyc-input w-auto py-1.5 text-xs bg-white">
                        <option value="">All Login Activity</option>
                        <option value="logged_in" @selected(($filters['login_status'] ?? '') === 'logged_in')>Logged In Before ({{ $loggedInCount ?? 0 }})</option>
                        <option value="never" @selected(($filters['login_status'] ?? '') === 'never')>Never Logged In</option>
                    </select>
                    <button type="submit" class="btn-pyc-primary py-1.5 px-3.5 text-xs">
                        <x-pyc-icon name="funnel" />
                        <span>Filter</span>
                    </button>
                </form>
            </div>
            <div class="overflow-x-auto">
                <table class="min-w-full divide-y divide-slate-200 text-sm">
                    <thead class="bg-slate-50 text-xs uppercase text-slate-500">
                        <tr>
                            <th class="px-5 py-3 text-left font-semibold">User &amp; Society</th>
                            <th class="px-5 py-3 text-left font-semibold">2FA</th>
                            <th class="px-5 py-3 text-left font-semibold">Last Login</th>
                            <th class="px-5 py-3 text-left font-semibold">Role &amp; Status</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100">
                        @forelse($users as $managedUser)
                            @php
                                $userMember = $managedUser->memberAccount?->member;
                                $userSocieties = $userMember?->groups ?? collect();
                                $userPhoto = $managedUser->avatarUrl() ?: $userMember?->photoUrl();
                                $nameParts = preg_split('/\s+/', trim((string) $managedUser->name)) ?: [];
                                $initials = strtoupper(substr((string) ($nameParts[0] ?? 'U'), 0, 1).substr((string) ($nameParts[1] ?? ($nameParts[0] ?? '')), 0, 1));
                                $avatarPalettes = [
                                    'bg-[#0F2D59] text-white',
                                    'bg-[#D4A017] text-white',
                                    'bg-[#1B6B5A] text-white',
                                    'bg-[#2563EB] text-white',
                                ];
                                $avatarCls = $avatarPalettes[$loop->index % count($avatarPalettes)];
                            @endphp
                            <tr class="hover:bg-slate-50/70 transition-colors">
                                <td class="px-5 py-3.5">
                                    <div class="flex items-start gap-3">
                                        <a href="{{ route('admin.users.show', $managedUser) }}" class="shrink-0 group">
                                            @if($userPhoto)
                                                <img src="{{ $userPhoto }}" alt="{{ $managedUser->name }}" class="h-9 w-9 rounded-full object-cover ring-2 ring-slate-200 group-hover:ring-[#1E549F] transition">
                                            @else
                                                <span class="inline-flex h-9 w-9 items-center justify-center rounded-full text-xs font-extrabold tracking-tight {{ $avatarCls }} group-hover:ring-2 group-hover:ring-[#1E549F] transition">
                                                    {{ $initials }}
                                                </span>
                                            @endif
                                        </a>
                                        <div class="min-w-0">
                                            <a href="{{ route('admin.users.show', $managedUser) }}" class="font-bold text-slate-900 hover:text-[#1E549F] hover:underline">
                                                {{ $managedUser->name }}
                                            </a>
                                            <p class="text-xs text-slate-500">{{ $managedUser->email }}</p>
                                            @if($managedUser->phone)
                                                <p class="text-xs text-slate-400">{{ $managedUser->phone }}</p>
                                            @endif
                                            @if($userSocieties->isNotEmpty())
                                                <div class="flex flex-wrap gap-1 mt-1.5">
                                                    @foreach($userSocieties as $uSoc)
                                                        <span class="px-2 py-0.5 rounded-full bg-sky-50 border border-sky-200/80 text-[10px] font-bold text-[#0F2D59]">
                                                            {{ $uSoc->name }}
                                                        </span>
                                                    @endforeach
                                                </div>
                                            @endif
                                        </div>
                                    </div>
                                </td>
                                <td class="px-5 py-3.5 whitespace-nowrap">
                                    @if($managedUser->hasConfirmedTwoFactorAuthentication())
                                        <span class="inline-flex items-center gap-1.5 px-2.5 py-0.5 rounded-full text-xs font-semibold bg-emerald-50 text-emerald-700">
                                            <span class="h-1.5 w-1.5 rounded-full bg-emerald-500"></span>
                                            <span>Confirmed</span>
                                        </span>
                                    @else
                                        <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-semibold bg-amber-50 text-amber-700">Unconfirmed</span>
                                    @endif
                                </td>
                                <td class="px-5 py-3.5 whitespace-nowrap text-xs">
                                    @if($managedUser->last_login_at)
                                        <span class="font-medium text-slate-700">
                                            {{ $managedUser->last_login_at->timezone('Africa/Accra')->format('d M Y, H:i') }}
                                        </span>
                                    @else
                                        <span class="text-slate-400">
                                            Never logged in
                                        </span>
                                    @endif
                                </td>
                                <td class="px-5 py-3.5">
                                    <form method="POST" action="{{ route('admin.users.update', $managedUser) }}" class="flex flex-wrap items-center gap-2">
                                        @csrf
                                        @method('PATCH')
                                        <select name="role" class="rounded-lg border border-slate-300 px-2.5 py-1.5 text-xs bg-white">
                                            @foreach($roles as $role)
                                                <option value="{{ $role->name }}" @selected($managedUser->hasRole($role->name))>
                                                    {{ $role->name }}
                                                </option>
                                            @endforeach
                                        </select>
                                        <select name="status" class="rounded-lg border border-slate-300 px-2.5 py-1.5 text-xs bg-white">
                                            <option value="active" @selected($managedUser->status === 'active')>Active</option>
                                            <option value="suspended" @selected($managedUser->status === 'suspended')>Suspended</option>
                                        </select>
                                        <button type="submit" class="inline-flex items-center gap-1 rounded-lg bg-[#0B2545] px-3 py-1.5 text-xs font-semibold text-white hover:bg-[#16407B] cursor-pointer transition">
                                            <x-pyc-icon name="check" class="h-3.5 w-3.5" />
                                            <span>Save</span>
                                        </button>
                                    </form>
                                    <details class="mt-2">
                                        <summary class="inline-flex items-center gap-1 text-[11px] font-bold text-[#1E549F] hover:underline cursor-pointer">
                                            <x-pyc-icon name="lock" class="h-3 w-3" />
                                            <span>Reset Password (Offline / Temp)</span>
                                        </summary>
                                        <form method="POST" action="{{ route('admin.users.reset-password', $managedUser) }}" class="mt-2 flex flex-wrap items-center gap-2">
                                            @csrf
                                            <input type="text" name="new_password" autocomplete="off"
                                                   placeholder="Leave blank to auto-generate"
                                                   class="rounded-lg border border-slate-300 px-2.5 py-1 text-xs w-52">
                                            <button type="submit" class="inline-flex items-center gap-1 rounded-lg bg-amber-600 px-3 py-1 text-xs font-semibold text-white hover:bg-amber-700 cursor-pointer">
                                                <x-pyc-icon name="lock" class="h-3 w-3" />
                                                <span>Set Temp Password</span>
                                            </button>
                                        </form>
                                    </details>
                                    @if($managedUser->hasConfirmedTwoFactorAuthentication() || ! empty($managedUser->two_factor_secret) || ! empty($managedUser->two_factor_pin_hash) || $managedUser->sms_two_factor_enabled)
                                        <form method="POST"
                                              action="{{ route('admin.users.reset-two-factor', $managedUser) }}"
                                              class="mt-1.5"
                                              data-swal-confirm="Nullify and reset 2FA (Authenticator, PIN &amp; Recovery Codes) for {{ $managedUser->name }}?"
                                              data-swal-title="Reset User 2FA"
                                              data-swal-confirm-text="Yes, Nullify 2FA"
                                              data-swal-variant="danger">
                                            @csrf
                                            <button type="submit" class="inline-flex items-center gap-1 text-[11px] font-bold text-rose-700 hover:underline cursor-pointer">
                                                <x-pyc-icon name="shield" class="h-3 w-3" />
                                                <span>Reset / Nullify 2FA</span>
                                            </button>
                                        </form>
                                    @endif
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="4" class="px-5 py-10 text-center text-sm text-slate-400">
                                    No portal accounts match the selected filters.
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
            <div class="px-6 py-3 border-t border-slate-100">
                {{ $users->links() }}
            </div>
        </div>
    </div>

    <!-- Tab 2: Provision Council Account (Separate Section) -->
    <div id="pycUserTab-provision" class="{{ $activeUserTab === 'provision' ? '' : 'hidden' }}">
        <div class="max-w-xl pyc-card p-6 sm:p-7">
            <div class="flex items-center justify-between gap-2 mb-4">
                <div>
                    <h2 class="text-base font-extrabold text-slate-900">Provision Council Account</h2>
                    <p class="text-xs text-slate-500">Officers must enable 2FA upon first sign-in.</p>
                </div>
                <button type="button"
                        onclick="window.pycSwitchUserTab('accounts')"
                        class="text-xs font-bold text-[#1E549F] hover:underline cursor-pointer">
                    &larr; Back to Accounts
                </button>
            </div>

            <form method="POST" action="{{ route('admin.users.store') }}" class="space-y-4">
                @csrf
                <div>
                    <label class="block text-xs font-semibold text-slate-700">Full Name</label>
                    <input type="text" name="name" value="{{ old('name') }}" required
                           class="mt-1 block w-full rounded-xl border border-slate-300 px-3 py-2 text-sm">
                </div>
                <div>
                    <label class="block text-xs font-semibold text-slate-700">Email Address</label>
                    <input type="email" name="email" value="{{ old('email') }}" required
                           class="mt-1 block w-full rounded-xl border border-slate-300 px-3 py-2 text-sm">
                </div>
                <div>
                    <label class="block text-xs font-semibold text-slate-700">Phone Number (+233...)</label>
                    <input type="text" name="phone" value="{{ old('phone') }}" placeholder="+233240000000"
                           class="mt-1 block w-full rounded-xl border border-slate-300 px-3 py-2 text-sm">
                </div>
                <div>
                    <label class="block text-xs font-semibold text-slate-700">Assigned CYC Role</label>
                    <select name="role" required class="mt-1 block w-full rounded-xl border border-slate-300 px-3 py-2 text-sm bg-white">
                        @foreach($roles as $role)
                            <option value="{{ $role->name }}" @selected(old('role') === $role->name)>
                                {{ $role->name }}
                            </option>
                        @endforeach
                    </select>
                </div>
                <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                    <div>
                        <label class="block text-xs font-semibold text-slate-700">Initial Temporary Password</label>
                        <input type="password" name="password" required autocomplete="new-password"
                               class="mt-1 block w-full rounded-xl border border-slate-300 px-3 py-2 text-sm">
                    </div>
                    <div>
                        <label class="block text-xs font-semibold text-slate-700">Confirm Password</label>
                        <input type="password" name="password_confirmation" required autocomplete="new-password"
                               class="mt-1 block w-full rounded-xl border border-slate-300 px-3 py-2 text-sm">
                    </div>
                </div>
                <button type="submit" class="btn-pyc-primary w-full py-2.5">
                    Create Account
                </button>
            </form>
        </div>
    </div>

    <script>
        window.pycSwitchUserTab = function (tab) {
            ['accounts', 'provision'].forEach(function (name) {
                const panel = document.getElementById('pycUserTab-' + name);
                const btn = document.getElementById('pycUserTabBtn-' + name);
                const active = name === tab;
                if (panel) panel.classList.toggle('hidden', !active);
                if (btn) {
                    btn.className = active
                        ? 'px-4 py-2 rounded-xl text-xs font-bold transition cursor-pointer bg-[#0F2D59] text-white shadow-xs'
                        : 'px-4 py-2 rounded-xl text-xs font-bold transition cursor-pointer bg-white text-slate-600 border border-slate-200 hover:bg-slate-50';
                }
            });
        };
    </script>
@endcomponent
